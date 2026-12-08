<?php
require_once __DIR__ . '/includes/auth.php';

$pdo = db();
$eventId = (int)($_GET['id'] ?? 0);

if ($eventId > 0) {
    $stmt = $pdo->prepare(
        'SELECT e.*, c.name AS category_name
         FROM events e
         JOIN categories c ON c.id = e.category_id
         WHERE e.id = ? LIMIT 1'
    );
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
} else {
    $event = $pdo->query(
        'SELECT e.*, c.name AS category_name
         FROM events e
         JOIN categories c ON c.id = e.category_id
         WHERE e.status = "upcoming"
         ORDER BY e.event_date ASC LIMIT 1'
    )->fetch();
}

$pageTitle = $event ? $event['title'] . ' | Eventre' : 'Event Not Found | Eventre';
$activeNav = 'events';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3><?= $event ? e($event['title']) : 'Event Not Found' ?></h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item"><a href="events.php">Events</a></li>
          <li class="breadcrumb-item active">Details</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!$event): ?>
      <div class="empty-state">
        <i class="fa fa-exclamation-circle"></i>
        <h4>Event Not Found</h4>
        <p>The event you are looking for may have been removed or is no longer available.</p>
        <a href="events.php" class="btn-eventre">Back to Events</a>
      </div>
    <?php else: ?>
      <div class="row">
        <div class="col-lg-8 mb-4">
          <div class="app-card p-0 overflow-hidden">
            <img src="<?= e($event['image_path']) ?>" alt="<?= e($event['title']) ?>"
                 style="width:100%; height:380px; object-fit:cover;">
            <div class="p-4">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <span class="status-badge status-<?= e($event['status']) ?>"><?= e($event['status']) ?></span>
                <span class="badge badge-light border px-3 py-2"><?= e($event['category_name']) ?></span>
              </div>
              <h2 class="mb-3" style="color:var(--ev-navy);"><?= e($event['title']) ?></h2>
              <p class="mb-4" style="line-height:1.8;"><?= nl2br(e($event['description'])) ?></p>

              <?php
              $highlights = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $event['highlights'] ?? '')));
              if ($highlights):
              ?>
                <h4 class="mb-3" style="color:var(--ev-navy);">Event Highlights</h4>
                <ul class="list-unstyled mb-0">
                  <?php foreach ($highlights as $hl): ?>
                    <li class="mb-2"><i class="fa fa-check-circle text-success mr-2"></i><?= e($hl) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="app-card">
            <h4 class="form-section-title">Event Information</h4>
            <ul class="event-meta-list mb-4">
              <li><i class="fa fa-tag"></i> <strong>Category:</strong> <?= e($event['category_name']) ?></li>
              <li><i class="fa fa-calendar"></i> <strong>Date:</strong> <?= date('d F Y', strtotime($event['event_date'])) ?></li>
              <li><i class="fa fa-clock-o"></i> <strong>Time:</strong> <?= date('g:i A', strtotime($event['event_time'])) ?></li>
              <li><i class="fa fa-map-marker"></i> <strong>Location:</strong> <?= e($event['location']) ?></li>
              <li>
                <i class="fa fa-ticket"></i>
                <strong>Availability:</strong>
                <?php if ((int)$event['available_tickets'] > 0 && $event['status'] === 'upcoming'): ?>
                  <span class="text-success font-weight-bold"><?= (int)$event['available_tickets'] ?> / <?= (int)$event['total_tickets'] ?> left</span>
                <?php else: ?>
                  <span class="text-danger font-weight-bold">Unavailable</span>
                <?php endif; ?>
              </li>
            </ul>

            <h5 class="mb-3" style="color:var(--ev-navy);">Ticket Tiers</h5>
            <div class="border rounded p-3 mb-4 bg-light">
              <div class="d-flex justify-content-between mb-2">
                <span>VIP Pass</span>
                <strong><?= format_lkr($event['vip_price']) ?></strong>
              </div>
              <div class="d-flex justify-content-between mb-2">
                <span>Standard Pass</span>
                <strong><?= format_lkr($event['standard_price']) ?></strong>
              </div>
              <div class="d-flex justify-content-between">
                <span>General Pass</span>
                <strong><?= format_lkr($event['general_price']) ?></strong>
              </div>
            </div>

            <?php if ((int)$event['available_tickets'] > 0 && $event['status'] === 'upcoming'): ?>
              <a href="checkout.php?event_id=<?= (int)$event['id'] ?>" class="btn-eventre w-100 mb-2">
                <i class="fa fa-ticket"></i> Book Tickets Now
              </a>
            <?php else: ?>
              <button type="button" class="btn btn-secondary w-100 mb-2" disabled>Booking Closed</button>
            <?php endif; ?>
            <a href="events.php" class="btn-eventre-outline w-100">
              <i class="fa fa-arrow-left"></i> Back to Events
            </a>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
