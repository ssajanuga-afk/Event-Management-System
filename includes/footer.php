<?php
/**
 * Shared Public Footer & JavaScript Bundles
 */
$extraScripts = $extraScripts ?? '';
?>
</main>

<footer class="footer-main">
  <div class="container">
    <div class="row">
      <div class="col-md-12">
        <div class="block text-center">
          <div class="footer-logo">
            <a href="index.php">
              <img src="images/footer-logo.png" alt="Eventre" class="img-fluid">
            </a>
          </div>
          <ul class="list-inline mb-4 footer-nav-links">
            <li class="list-inline-item mx-2"><a href="index.php">Home</a></li>
            <li class="list-inline-item mx-2"><a href="events.php">Events</a></li>
            <li class="list-inline-item mx-2"><a href="schedule.php">Schedule</a></li>
            <li class="list-inline-item mx-2"><a href="pricing.php">Pricing</a></li>
            <li class="list-inline-item mx-2"><a href="about-us.php">About</a></li>
            <li class="list-inline-item mx-2"><a href="FAQ.php">FAQ</a></li>
            <li class="list-inline-item mx-2"><a href="contact.php">Contact</a></li>
          </ul>
          <ul class="social-links-footer list-inline">
            <li class="list-inline-item"><a href="contact.php" aria-label="Facebook"><i class="fa fa-facebook"></i></a></li>
            <li class="list-inline-item"><a href="contact.php" aria-label="Twitter"><i class="fa fa-twitter"></i></a></li>
            <li class="list-inline-item"><a href="contact.php" aria-label="Instagram"><i class="fa fa-instagram"></i></a></li>
            <li class="list-inline-item"><a href="contact.php" aria-label="LinkedIn"><i class="fa fa-linkedin"></i></a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</footer>

<footer class="subfooter">
  <div class="container">
    <div class="row">
      <div class="col-md-6 align-self-center">
        <div class="copyright-text">
          <p><a href="index.php">Eventre</a> &#169; <?= date('Y') ?> All Rights Reserved</p>
        </div>
      </div>
      <div class="col-md-6">
        <a href="#" class="to-top" aria-label="Back to top"><i class="fa fa-angle-up"></i></a>
      </div>
    </div>
  </div>
</footer>

<!-- JAVASCRIPTS -->
<script src="plugins/jquery/jquery.js"></script>
<script src="plugins/popper/popper.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.min.js"></script>
<script src="plugins/smoothscroll/SmoothScroll.min.js"></script>
<script src="plugins/isotope/mixitup.min.js"></script>
<script src="plugins/magnific-popup/jquery.magnific-popup.min.js"></script>
<script src="plugins/slick/slick.min.js"></script>
<script src="plugins/syotimer/jquery.syotimer.min.js"></script>
<script src="js/custom.js"></script>
<script src="js/app.js"></script>
<?= $extraScripts ?>
</body>
</html>
