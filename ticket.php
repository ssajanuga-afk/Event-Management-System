<?php
require_once __DIR__ . '/includes/auth.php';

$user = require_user();
$pdo = db();

$ticketId = (int)($_GET['id'] ?? 0);
$bookingId = (int)($_GET['booking_id'] ?? 0);

if ($ticketId > 0) {
    $stmt = $pdo->prepare(
        'SELECT t.*, b.booking_code, b.attendee_name, b.total_amount,
                e.title AS event_title, e.event_date, e.event_time, e.location,
                p.payment_status
         FROM tickets t
         JOIN bookings b ON b.id = t.booking_id
         JOIN events e ON e.id = t.event_id
         LEFT JOIN payments p ON p.booking_id = b.id
         WHERE t.id = ? AND t.user_id = ? LIMIT 1'
    );
    $stmt->execute([$ticketId, (int)$user['id']]);
} elseif ($bookingId > 0) {
    $stmt = $pdo->prepare(
        'SELECT t.*, b.booking_code, b.attendee_name, b.total_amount,
                e.title AS event_title, e.event_date, e.event_time, e.location,
                p.payment_status
         FROM tickets t
         JOIN bookings b ON b.id = t.booking_id
         JOIN events e ON e.id = t.event_id
         LEFT JOIN payments p ON p.booking_id = b.id
         WHERE t.booking_id = ? AND t.user_id = ? LIMIT 1'
    );
    $stmt->execute([$bookingId, (int)$user['id']]);
} else {
    redirect('my-tickets.php');
}

$ticket = $stmt->fetch();

$pageTitle = 'My E-Ticket | Eventre';
$activeNav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">
        <?php if (!$ticket): ?>
          <div class="empty-state">
            <i class="fa fa-ticket"></i>
            <h4>E-Ticket Not Available Yet</h4>
            <p>Tickets are issued automatically once booking payment is confirmed.</p>
            <a href="my-tickets.php" class="btn-eventre">Back to My Tickets</a>
          </div>
        <?php else: ?>
          <div class="text-center mb-4 no-print">
            <h2 style="color:var(--ev-navy);">Your Official E-Ticket</h2>
            <p class="text-muted">Present this pass at the event entrance for fast check-in.</p>
          </div>

          <div class="ticket-sheet">
            <div class="ticket-sheet-header">
              <div>
                <h3 class="text-white mb-1">Event<span style="color:var(--ev-primary);">re</span></h3>
                <span class="small text-light">Official Event Entry Pass</span>
              </div>
              <span class="status-badge status-<?= e($ticket['ticket_status']) ?>" style="font-size:13px;padding:7px 16px;">
                <?= strtoupper(e($ticket['ticket_status'])) ?>
              </span>
            </div>

            <div class="p-4 p-md-5">
              <h3 class="mb-4" style="color:var(--ev-navy);"><?= e($ticket['event_title']) ?></h3>

              <div class="row">
                <div class="col-md-4 col-6 mb-3">
                  <div class="small text-muted text-uppercase">Attendee</div>
                  <strong><?= e($ticket['attendee_name']) ?></strong>
                </div>
                <div class="col-md-4 col-6 mb-3">
                  <div class="small text-muted text-uppercase">Ticket Tier</div>
                  <strong><?= e($ticket['ticket_type']) ?></strong>
                </div>
                <div class="col-md-4 col-6 mb-3">
                  <div class="small text-muted text-uppercase">Quantity</div>
                  <strong><?= (int)$ticket['quantity'] ?> Ticket(s)</strong>
                </div>
                <div class="col-md-4 col-6 mb-3">
                  <div class="small text-muted text-uppercase">Event Date</div>
                  <strong><?= date('d F Y', strtotime($ticket['event_date'])) ?></strong>
                </div>
                <div class="col-md-4 col-6 mb-3">
                  <div class="small text-muted text-uppercase">Event Time</div>
                  <strong><?= date('g:i A', strtotime($ticket['event_time'])) ?></strong>
                </div>
                <div class="col-md-4 col-6 mb-3">
                  <div class="small text-muted text-uppercase">Venue</div>
                  <strong><?= e($ticket['location']) ?></strong>
                </div>
              </div>

              <div class="ticket-sheet-divider"></div>

              <div class="row align-items-center">
                <div class="col-md-7 mb-3 mb-md-0">
                  <h5 style="color:var(--ev-navy);">Pass Verification</h5>
                  <p class="mb-1"><strong>Ticket Code:</strong> <?= e($ticket['ticket_code']) ?></p>
                  <p class="mb-1"><strong>Booking Code:</strong> <?= e($ticket['booking_code']) ?></p>
                  <p class="mb-1"><strong>Total Paid:</strong> <?= format_lkr($ticket['total_amount']) ?></p>
                  <p class="mb-0"><strong>Payment Status:</strong> <span class="status-badge status-<?= e($ticket['payment_status'] ?? 'paid') ?>"><?= e($ticket['payment_status'] ?? 'paid') ?></span></p>
                </div>
                <div class="col-md-5 text-center">
                  <div id="localQrBox" class="d-inline-block p-2 border rounded bg-white"></div>
                  <div class="small text-muted mt-2">Pass Code: <?= e($ticket['ticket_code']) ?></div>
                </div>
              </div>
            </div>

            <div class="bg-light text-center p-3 small text-muted border-top">
              Valid for registered event entry only. Issued on <?= date('d M Y, g:i A', strtotime($ticket['issued_at'])) ?>.
            </div>
          </div>

          <div class="text-center mt-4 no-print">
            <button type="button" onclick="window.print()" class="btn-eventre mr-2 mb-2">
              <i class="fa fa-print"></i> Print / Save PDF
            </button>
            <a href="my-tickets.php" class="btn-navy mb-2">
              <i class="fa fa-arrow-left"></i> Back to My Tickets
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php
if ($ticket) {
    $codeJson = json_encode($ticket['ticket_code'] . '|' . $ticket['booking_code']);
    $extraScripts = '<script>
    (function () {
      var box = document.getElementById("localQrBox");
      if (!box) return;
      var text = ' . $codeJson . ';
      var size = 13;
      var cells = [];
      var hash = 2166136261;
      for (var i = 0; i < text.length; i++) {
        hash ^= text.charCodeAt(i);
        hash = Math.imul(hash, 16777619);
      }
      var svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"130\" height=\"130\" viewBox=\"0 0 13 13\">";
      svg += "<rect width=\"13\" height=\"13\" fill=\"#ffffff\"/>";
      for (var r = 0; r < size; r++) {
        for (var c = 0; c < size; c++) {
          var finder = (r < 4 && c < 4) || (r < 4 && c >= size - 4) || (r >= size - 4 && c < 4);
          var border = finder && (r === 0 || c === 0 || r === 3 || c === 3 || r === size - 1 || c === size - 1 || r === size - 4 || c === size - 4);
          var center = finder && ((r >= 1 && r <= 2 && c >= 1 && c <= 2) || (r >= 1 && r <= 2 && c >= size - 3 && c <= size - 2) || (r >= size - 3 && r <= size - 2 && c >= 1 && c <= 2));
          var bit = ((hash >> ((r * size + c) % 31)) ^ (r * 7 + c * 13)) & 1;
          if (finder ? (border || center) : bit === 1) {
            svg += "<rect x=\"" + c + "\" y=\"" + r + "\" width=\"1\" height=\"1\" fill=\"#171d35\"/>";
          }
        }
      }
      svg += "</svg>";
      box.innerHTML = svg;
    })();
    </script>';
}
require_once __DIR__ . '/includes/footer.php';
?>
