<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$categories = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name ASC')->fetchAll();

$search = trim($_GET['q'] ?? '');
$catId = (int)($_GET['category'] ?? 0);
$sort = $_GET['sort'] ?? 'date_asc';

$where = ['e.status = "upcoming"'];
$params = [];

if ($search !== '') {
    $where[] = '(e.title LIKE ? OR e.location LIKE ? OR e.description LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($catId > 0) {
    $where[] = 'e.category_id = ?';
    $params[] = $catId;
}

$orderBy = match ($sort) {
    'price_asc' => 'e.general_price ASC',
    'price_desc' => 'e.general_price DESC',
    default => 'e.event_date ASC, e.event_time ASC',
};

$sql = 'SELECT e.*, c.name AS category_name
        FROM events e
        JOIN categories c ON c.id = e.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ' . $orderBy;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$pageTitle = 'Explore Events | Eventre';
$activeNav = 'events';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Explore Events</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">Events</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <!-- Filter & Search Bar -->
    <div class="app-card mb-4">
      <form method="GET" action="events.php" class="row align-items-end">
        <div class="col-lg-5 col-md-6 form-group-app mb-lg-0">
          <label for="searchQuery">Search Events</label>
          <input type="text" id="searchQuery" name="q" class="form-control-app"
                 placeholder="Search by event name or city (e.g. Colombo)..." value="<?= e($search) ?>">
        </div>
        <div class="col-lg-3 col-md-6 form-group-app mb-lg-0">
          <label for="categoryFilter">Category</label>
          <select id="categoryFilter" name="category" class="form-control-app">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>" <?= $catId === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-lg-2 col-md-6 form-group-app mb-lg-0">
          <label for="sortFilter">Sort By</label>
          <select id="sortFilter" name="sort" class="form-control-app">
            <option value="date_asc" <?= $sort === 'date_asc' ? 'selected' : '' ?>>Soonest Date</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Lowest Price</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Highest Price</option>
          </select>
        </div>
        <div class="col-lg-2 col-md-6 d-flex gap-2">
          <button type="submit" class="btn-eventre w-100"><i class="fa fa-search"></i> Filter</button>
        </div>
      </form>
    </div>

    <?php if ($events): ?>
      <div class="row">
        <?php foreach ($events as $ev): ?>
          <div class="col-lg-4 col-md-6 mb-4">
            <div class="event-card">
              <div class="event-card-media">
                <img src="<?= e($ev['image_path']) ?>" alt="<?= e($ev['title']) ?>">
                <span class="event-category-badge"><?= e($ev['category_name']) ?></span>
                <span class="event-price-badge">From LKR <?= number_format((float)$ev['general_price'], 0) ?></span>
              </div>
              <div class="event-card-body">
                <h4><?= e($ev['title']) ?></h4>
                <p class="text-muted small mb-3"><?= e(mb_strimwidth($ev['description'], 0, 110, '...')) ?></p>
                <ul class="event-meta-list">
                  <li><i class="fa fa-calendar"></i> <?= date('d F Y', strtotime($ev['event_date'])) ?> &bull; <?= date('g:i A', strtotime($ev['event_time'])) ?></li>
                  <li><i class="fa fa-map-marker"></i> <?= e($ev['location']) ?></li>
                  <li>
                    <i class="fa fa-ticket"></i>
                    <?php if ((int)$ev['available_tickets'] > 0): ?>
                      <span><?= (int)$ev['available_tickets'] ?> tickets available</span>
                    <?php else: ?>
                      <span class="text-danger font-weight-bold">Sold Out</span>
                    <?php endif; ?>
                  </li>
                </ul>
                <div class="event-card-footer">
                  <a href="event-details.php?id=<?= (int)$ev['id'] ?>" class="btn-eventre btn-sm-app w-100">
                    View Details <i class="fa fa-arrow-right"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <i class="fa fa-calendar-times-o"></i>
        <h4>No Events Matched Your Search</h4>
        <p>Try clearing your filters or browsing all upcoming events.</p>
        <a href="events.php" class="btn-eventre">Show All Events</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
