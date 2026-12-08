<?php
require_once __DIR__ . '/includes/auth.php';
http_response_code(404);

$pageTitle = 'Page Not Found | Eventre';
$activeNav = '';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-title bg-title overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-12 text-center">
        <div class="title"><h3>Page Not Found</h3></div>
        <ol class="breadcrumb p-0 m-0">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">404</li>
        </ol>
      </div>
    </div>
  </div>
</section>

<section class="section error">
  <div class="container">
    <div class="row">
      <div class="col-md-6 m-auto">
        <div class="block text-center">
          <img src="images/404.png" alt="404 Not Found" class="img-fluid">
          <h3>Oops!... <span>Page Not Found.</span></h3>
          <a href="index.php" class="btn btn-main-md">Go to home</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/newsletter-section.php'; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
