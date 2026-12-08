<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Our Gallery | Eventre';
$activeNav = 'gallery';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Our Gallery</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">Gallery</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section gallery">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="controls">
          <button type="button" class="control mixitup-control-active" data-filter="all">All</button>
          <button type="button" class="control" data-filter=".conference">Conference</button>
          <button type="button" class="control" data-filter=".meeting">Meeting</button>
          <button type="button" class="control" data-filter=".events">Events</button>
          <button type="button" class="control" data-filter=".party">Party</button>
          <button type="button" class="control" data-filter=".concert">Concert</button>
        </div>
        <div class="gallery-wrapper">
          <?php
          $galleryItems = [
              ['meeting', 'images/gallery/gallery-one.jpg', 'images/gallery/gallery-popup-one.jpg'],
              ['party events', 'images/gallery/gallery-two.jpg', 'images/gallery/gallery-popup-two.jpg'],
              ['meeting party', 'images/gallery/gallery-three.jpg', 'images/gallery/gallery-popup-three.jpg'],
              ['meeting concert', 'images/gallery/gallery-four.jpg', 'images/gallery/gallery-popup-four.jpg'],
              ['concert party', 'images/gallery/gallery-five.jpg', 'images/gallery/gallery-popup-five.jpg'],
              ['events conference', 'images/gallery/gallery-six.jpg', 'images/gallery/gallery-popup-six.jpg'],
          ];
          foreach ($galleryItems as $idx => $item):
          ?>
          <div class="gallery-item mix <?= e($item[0]) ?>">
            <div class="image-block">
              <div class="image">
                <img src="<?= e($item[1]) ?>" alt="Eventre Gallery <?= $idx + 1 ?>" class="img-fluid">
                <div class="primary-overlay">
                  <a class="image-popup" data-effect="mfp-with-zoom" href="<?= e($item[2]) ?>">
                    <i class="fa fa-picture-o"></i>
                  </a>
                </div>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/newsletter-section.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
