<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/validation.php';
require_once __DIR__ . '/includes/admin-sidebar.php';

$admin = require_admin();
$pdo = db();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$galleryChoices = [
    'images/gallery/gallery-less-one.jpg',
    'images/gallery/gallery-less-two.jpg',
    'images/gallery/gallery-less-three.jpg',
    'images/gallery/gallery-less-four.jpg',
    'images/gallery/gallery-less-five.jpg',
    'images/gallery/gallery-less-six.jpg',
];

$errors = [];
$editEvent = null;
$showForm = isset($_GET['action']) && $_GET['action'] === 'add';

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $st = $pdo->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $editEvent = $st->fetch();
    if ($editEvent) {
        $showForm = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('error', 'Invalid security token.');
        redirect('admin-events.php');
    }

    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'delete') {
        $delId = (int)($_POST['event_id'] ?? 0);
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE event_id = ?');
        $cntStmt->execute([$delId]);
        if ((int)$cntStmt->fetchColumn() > 0) {
            set_flash('error', 'Cannot delete an event with existing bookings. Set its status to Cancelled instead.');
        } else {
            $del = $pdo->prepare('DELETE FROM events WHERE id = ?');
            $del->execute([$delId]);
            set_flash('success', 'Event deleted successfully.');
        }
        redirect('admin-events.php');
    }

    if ($postAction === 'save') {
        $showForm = true;
        $eventId = (int)($_POST['event_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $highlights = trim($_POST['highlights'] ?? '');
        $eventDate = $_POST['event_date'] ?? '';
        $eventTime = $_POST['event_time'] ?? '';
        $location = trim($_POST['location'] ?? '');
        $imagePath = $_POST['image_path'] ?? $galleryChoices[0];
        $vipPrice = (float)($_POST['vip_price'] ?? 0);
        $stdPrice = (float)($_POST['standard_price'] ?? 0);
        $genPrice = (float)($_POST['general_price'] ?? 0);
        $totalTickets = (int)($_POST['total_tickets'] ?? 0);
        $availTickets = (int)($_POST['available_tickets'] ?? 0);
        $status = $_POST['status'] ?? 'upcoming';
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;

        [$okTitle, $errTitle] = validate_required_text($title, 'Event Title', 3, 180);
        if (!$okTitle) $errors['title'] = $errTitle;
        if ($categoryId <= 0) $errors['category_id'] = 'Please select a category.';
        [$okDesc, $errDesc] = validate_required_text($description, 'Description', 10, 4000);
        if (!$okDesc) $errors['description'] = $errDesc;
        [$okDate, $errDate] = validate_date_value($eventDate, 'Event Date', false);
        if (!$okDate) $errors['event_date'] = $errDate;
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $eventTime)) $errors['event_time'] = 'Please provide a valid time.';
        [$okLoc, $errLoc] = validate_required_text($location, 'Location', 3, 180);
        if (!$okLoc) $errors['location'] = $errLoc;
        if ($vipPrice <= 0 || $stdPrice <= 0 || $genPrice <= 0) $errors['prices'] = 'All ticket prices must be greater than 0.';
        if ($totalTickets < 1 || $availTickets < 0 || $availTickets > $totalTickets) {
            $errors['tickets'] = 'Available tickets must be between 0 and total tickets.';
        }
        if (!in_array($status, ['upcoming', 'completed', 'cancelled'], true)) $status = 'upcoming';
        if (!in_array($imagePath, $galleryChoices, true)) $imagePath = $galleryChoices[0];

        if (!$errors) {
            $slugBase = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-'));
            $slug = $slugBase . ($eventId > 0 ? '-' . $eventId : '-' . substr(bin2hex(random_bytes(2)), 0, 4));
            if (strlen($eventTime) === 5) $eventTime .= ':00';

            if ($eventId > 0) {
                $upd = $pdo->prepare(
                    'UPDATE events
                     SET category_id = ?, title = ?, description = ?, highlights = ?, event_date = ?, event_time = ?,
                         location = ?, image_path = ?, vip_price = ?, standard_price = ?, general_price = ?,
                         total_tickets = ?, available_tickets = ?, status = ?, is_featured = ?
                     WHERE id = ?'
                );
                $upd->execute([
                    $categoryId, $title, $description, $highlights, $eventDate, $eventTime,
                    $location, $imagePath, $vipPrice, $stdPrice, $genPrice,
                    $totalTickets, $availTickets, $status, $isFeatured, $eventId,
                ]);
                set_flash('success', 'Event updated successfully.');
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO events
                     (category_id, title, slug, description, highlights, event_date, event_time, location, image_path,
                      vip_price, standard_price, general_price, total_tickets, available_tickets, status, is_featured)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $categoryId, $title, $slug, $description, $highlights, $eventDate, $eventTime, $location, $imagePath,
                    $vipPrice, $stdPrice, $genPrice, $totalTickets, $availTickets, $status, $isFeatured,
                ]);
                set_flash('success', 'New event added successfully.');
            }
            redirect('admin-events.php');
        } else {
            $editEvent = [
                'id' => $eventId, 'category_id' => $categoryId, 'title' => $title, 'description' => $description,
                'highlights' => $highlights, 'event_date' => $eventDate, 'event_time' => $eventTime,
                'location' => $location, 'image_path' => $imagePath, 'vip_price' => $vipPrice,
                'standard_price' => $stdPrice, 'general_price' => $genPrice, 'total_tickets' => $totalTickets,
                'available_tickets' => $availTickets, 'status' => $status, 'is_featured' => $isFeatured,
            ];
        }
    }
}

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT e.*, c.name AS category_name FROM events e JOIN categories c ON c.id = e.category_id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE e.title LIKE ? OR e.location LIKE ?';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= ' ORDER BY e.event_date ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$upcomingCount = 0;
$completedCount = 0;
foreach ($events as $ev) {
    if ($ev['status'] === 'upcoming') $upcomingCount++;
    if ($ev['status'] === 'completed') $completedCount++;
}

render_admin_portal_start('Manage Events', 'events', $admin);
?>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-card-info"><p>Total Events</p><h3><?= count($events) ?></h3></div><div class="stat-card-icon"><i class="fa fa-calendar"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Upcoming</p><h3><?= $upcomingCount ?></h3></div><div class="stat-card-icon"><i class="fa fa-clock-o"></i></div></div>
  <div class="stat-card"><div class="stat-card-info"><p>Completed</p><h3><?= $completedCount ?></h3></div><div class="stat-card-icon"><i class="fa fa-check"></i></div></div>
</div>

<?php if ($showForm): ?>
  <div class="app-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h4 class="mb-0" style="color:var(--ev-navy);"><?= !empty($editEvent['id']) ? 'Edit Event' : 'Add New Event' ?></h4>
      <a href="admin-events.php" class="btn-eventre-outline btn-sm-app">Close Form</a>
    </div>

    <?php if (!empty($errors['prices']) || !empty($errors['tickets'])): ?>
      <div class="app-alert app-alert-error"><?= e($errors['prices'] ?? $errors['tickets']) ?></div>
    <?php endif; ?>

    <form method="POST" action="admin-events.php" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form_action" value="save">
      <input type="hidden" name="event_id" value="<?= (int)($editEvent['id'] ?? 0) ?>">

      <div class="row">
        <div class="col-md-6 form-group-app">
          <label for="evTitle">Event Title</label>
          <input type="text" id="evTitle" name="title" class="form-control-app <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                 value="<?= e($editEvent['title'] ?? '') ?>" data-rule="required" required>
          <?php if (isset($errors['title'])): ?><span class="field-error"><?= e($errors['title']) ?></span><?php endif; ?>
        </div>

        <div class="col-md-3 form-group-app">
          <label for="evCategory">Category</label>
          <select id="evCategory" name="category_id" class="form-control-app" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= (int)($editEvent['category_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3 form-group-app">
          <label for="evStatus">Status</label>
          <select id="evStatus" name="status" class="form-control-app">
            <?php foreach (['upcoming', 'completed', 'cancelled'] as $st): ?>
              <option value="<?= $st ?>" <?= ($editEvent['status'] ?? 'upcoming') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="row">
        <div class="col-md-3 form-group-app">
          <label for="evDate">Event Date</label>
          <input type="date" id="evDate" name="event_date" class="form-control-app <?= isset($errors['event_date']) ? 'is-invalid' : '' ?>"
                 value="<?= e($editEvent['event_date'] ?? '2027-06-01') ?>" data-rule="date" required>
          <?php if (isset($errors['event_date'])): ?><span class="field-error"><?= e($errors['event_date']) ?></span><?php endif; ?>
        </div>
        <div class="col-md-3 form-group-app">
          <label for="evTime">Start Time</label>
          <input type="time" id="evTime" name="event_time" class="form-control-app"
                 value="<?= e(substr($editEvent['event_time'] ?? '18:00:00', 0, 5)) ?>" required>
        </div>
        <div class="col-md-6 form-group-app">
          <label for="evLocation">Location / Venue</label>
          <input type="text" id="evLocation" name="location" class="form-control-app <?= isset($errors['location']) ? 'is-invalid' : '' ?>"
                 value="<?= e($editEvent['location'] ?? '') ?>" placeholder="Colombo, Sri Lanka" data-rule="required" required>
          <?php if (isset($errors['location'])): ?><span class="field-error"><?= e($errors['location']) ?></span><?php endif; ?>
        </div>
      </div>

      <div class="row">
        <div class="col-md-2 form-group-app">
          <label for="vipPrice">VIP (LKR)</label>
          <input type="number" step="0.01" min="1" id="vipPrice" name="vip_price" class="form-control-app"
                 value="<?= e((string)($editEvent['vip_price'] ?? '5000')) ?>" data-rule="number" required>
        </div>
        <div class="col-md-2 form-group-app">
          <label for="stdPrice">Standard (LKR)</label>
          <input type="number" step="0.01" min="1" id="stdPrice" name="standard_price" class="form-control-app"
                 value="<?= e((string)($editEvent['standard_price'] ?? '2500')) ?>" data-rule="number" required>
        </div>
        <div class="col-md-2 form-group-app">
          <label for="genPrice">General (LKR)</label>
          <input type="number" step="0.01" min="1" id="genPrice" name="general_price" class="form-control-app"
                 value="<?= e((string)($editEvent['general_price'] ?? '1500')) ?>" data-rule="number" required>
        </div>
        <div class="col-md-2 form-group-app">
          <label for="totalTkt">Total Tickets</label>
          <input type="number" min="1" id="totalTkt" name="total_tickets" class="form-control-app"
                 value="<?= e((string)($editEvent['total_tickets'] ?? '200')) ?>" data-rule="number" required>
        </div>
        <div class="col-md-2 form-group-app">
          <label for="availTkt">Available</label>
          <input type="number" min="0" id="availTkt" name="available_tickets" class="form-control-app"
                 value="<?= e((string)($editEvent['available_tickets'] ?? '200')) ?>" data-rule="number" required>
        </div>
        <div class="col-md-2 form-group-app">
          <label for="evImg">Cover Image</label>
          <select id="evImg" name="image_path" class="form-control-app">
            <?php foreach ($galleryChoices as $idx => $img): ?>
              <option value="<?= e($img) ?>" <?= ($editEvent['image_path'] ?? '') === $img ? 'selected' : '' ?>>Gallery <?= $idx + 1 ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-group-app">
        <label for="evDesc">Description</label>
        <textarea id="evDesc" name="description" rows="3" class="form-control-app <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                  data-rule="required" required><?= e($editEvent['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])): ?><span class="field-error"><?= e($errors['description']) ?></span><?php endif; ?>
      </div>

      <div class="form-group-app">
        <label for="evHigh">Highlights (one per line)</label>
        <textarea id="evHigh" name="highlights" rows="2" class="form-control-app"><?= e($editEvent['highlights'] ?? '') ?></textarea>
      </div>

      <div class="form-group-app">
        <label class="d-inline-flex align-items-center" style="cursor:pointer;">
          <input type="checkbox" name="is_featured" value="1" class="mr-2" <?= !empty($editEvent['is_featured']) ? 'checked' : '' ?>>
          Feature this event on Homepage
        </label>
      </div>

      <button type="submit" class="btn-eventre mr-2">Save Event</button>
      <a href="admin-events.php" class="btn-eventre-outline">Cancel</a>
    </form>
  </div>
<?php endif; ?>

<div class="app-card">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="GET" action="admin-events.php" class="d-flex gap-2">
      <input type="text" name="q" class="form-control-app mr-2" placeholder="Search events..." value="<?= e($search) ?>">
      <button type="submit" class="btn-navy btn-sm-app">Search</button>
    </form>
    <a href="admin-events.php?action=add" class="btn-eventre btn-sm-app"><i class="fa fa-plus"></i> Add New Event</a>
  </div>

  <?php if ($events): ?>
    <div class="table-responsive-wrap">
      <table class="app-table">
        <thead>
          <tr>
            <th>Event</th>
            <th>Category</th>
            <th>Date</th>
            <th>Location</th>
            <th>Tickets</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($events as $ev): ?>
            <tr>
              <td><strong><?= e($ev['title']) ?></strong></td>
              <td><?= e($ev['category_name']) ?></td>
              <td><?= date('d M Y', strtotime($ev['event_date'])) ?></td>
              <td><?= e($ev['location']) ?></td>
              <td><?= (int)$ev['available_tickets'] ?> / <?= (int)$ev['total_tickets'] ?></td>
              <td><span class="status-badge status-<?= e($ev['status']) ?>"><?= e($ev['status']) ?></span></td>
              <td class="text-nowrap">
                <a href="admin-events.php?edit=<?= (int)$ev['id'] ?>" class="btn-navy btn-sm-app mr-1">Edit</a>
                <form method="POST" action="admin-events.php" class="d-inline" onsubmit="return confirm('Delete this event?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="form_action" value="delete">
                  <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                  <button type="submit" class="btn-danger-soft">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state"><i class="fa fa-calendar-o"></i><h4>No Events Found</h4></div>
  <?php endif; ?>
</div>

<?php render_admin_portal_end(); ?>
