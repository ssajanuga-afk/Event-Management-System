<?php
require_once __DIR__ . '/includes/auth.php';

$upcomingEvents = db()->query(
    'SELECT e.*, c.name AS category_name
     FROM events e
     JOIN categories c ON c.id = e.category_id
     WHERE e.status = "upcoming"
     ORDER BY e.event_date ASC, e.event_time ASC'
)->fetchAll();

$pageTitle = 'Event Schedule | Eventre';
$activeNav = 'schedule';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Event Schedule</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">Schedule</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section schedule">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="section-title">
          <h3>Upcoming <span class="alternate">Schedule</span></h3>
          <p>Live event dates, start times, venues, and quick booking links across our 2027 calendar.</p>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-12">
        <div class="schedule-tab">
          <ul class="nav nav-pills text-center">
            <li class="nav-item">
              <a class="nav-link active" href="#sched-live" data-toggle="pill">
                2027 Calendar <span>All Upcoming Events</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#sched-day1" data-toggle="pill">
                Conference Track <span>Tech &amp; Business</span>
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="#sched-day2" data-toggle="pill">
                Festival Track <span>Music &amp; Culture</span>
              </a>
            </li>
          </ul>
        </div>

        <div class="schedule-contents bg-schedule">
          <div class="tab-content" id="pills-tabContent">
            <div class="tab-pane fade show active schedule-item" id="sched-live">
              <ul class="m-0 p-0">
                <li class="headings">
                  <div class="time">Date &amp; Time</div>
                  <div class="speaker">Category</div>
                  <div class="subject">Event</div>
                  <div class="venue">Location</div>
                </li>
                <?php if ($upcomingEvents): ?>
                  <?php foreach ($upcomingEvents as $ev): ?>
                    <li class="schedule-details">
                      <div class="block">
                        <div class="time">
                          <i class="fa fa-calendar"></i>
                          <span class="time"><?= date('d M Y', strtotime($ev['event_date'])) ?> &bull; <?= date('g:i A', strtotime($ev['event_time'])) ?></span>
                        </div>
                        <div class="speaker">
                          <img src="<?= e($ev['image_path']) ?>" alt="<?= e($ev['title']) ?>" style="width:45px;height:45px;object-fit:cover;border-radius:50%;">
                          <span class="name"><?= e($ev['category_name']) ?></span>
                        </div>
                        <div class="subject">
                          <a href="event-details.php?id=<?= (int)$ev['id'] ?>" style="color:#222;font-weight:600;">
                            <?= e($ev['title']) ?>
                          </a>
                        </div>
                        <div class="venue"><?= e($ev['location']) ?></div>
                      </div>
                    </li>
                  <?php endforeach; ?>
                <?php else: ?>
                  <li class="schedule-details">
                    <div class="block"><div class="subject">No upcoming events scheduled at the moment.</div></div>
                  </li>
                <?php endif; ?>
              </ul>
            </div>

            <div class="tab-pane fade schedule-item" id="sched-day1">
              <ul class="m-0 p-0">
                <li class="headings">
                  <div class="time">Time</div>
                  <div class="speaker">Track</div>
                  <div class="subject">Session</div>
                  <div class="venue">Venue</div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">9:30 AM</span></div>
                    <div class="speaker"><span class="name">Technology &amp; AI</span></div>
                    <div class="subject">Applied AI &amp; Scalable Cloud Systems</div>
                    <div class="venue">Jaffna Cultural Hall</div>
                  </div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">11:30 AM</span></div>
                    <div class="speaker"><span class="name">Business &amp; Leadership</span></div>
                    <div class="subject">Product Design &amp; Digital Commerce</div>
                    <div class="venue">Earl's Regency, Kandy</div>
                  </div>
                </li>
              </ul>
            </div>

            <div class="tab-pane fade schedule-item" id="sched-day2">
              <ul class="m-0 p-0">
                <li class="headings">
                  <div class="time">Time</div>
                  <div class="speaker">Track</div>
                  <div class="subject">Program</div>
                  <div class="venue">Venue</div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">6:00 PM</span></div>
                    <div class="speaker"><span class="name">Music &amp; Concerts</span></div>
                    <div class="subject">Sunset Opening Acoustic Set</div>
                    <div class="venue">Galle Face Green</div>
                  </div>
                </li>
                <li class="schedule-details">
                  <div class="block">
                    <div class="time"><i class="fa fa-clock-o"></i><span class="time">8:30 PM</span></div>
                    <div class="speaker"><span class="name">Music &amp; Concerts</span></div>
                    <div class="subject">Main Stage Headliner Concert</div>
                    <div class="venue">Galle Face Green</div>
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/newsletter-section.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
