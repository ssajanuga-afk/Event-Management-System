<?php
/**
 * Reusable Newsletter Subscription Section
 */
$redirectTarget = basename($_SERVER['PHP_SELF'] ?? 'index.php');
?>
<section class="cta-subscribe bg-subscribe overlay-dark">
  <div class="container">
    <div class="row">
      <div class="col-md-6 mr-auto">
        <div class="content">
          <h3>Subscribe to Our <span class="alternate">Newsletter</span></h3>
          <p>Get notified about upcoming concerts, tech conferences, workshops, and early-bird ticket releases.</p>
        </div>
      </div>
      <div class="col-md-6 ml-auto align-self-center">
        <form action="newsletter-subscribe.php" method="POST" class="row" data-validate="true" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="redirect_to" value="<?= e($redirectTarget) ?>">
          <div class="col-lg-8 col-md-12 form-group-app mb-lg-0">
            <input type="email" name="newsletter_email" id="newsletterEmail_<?= e(pathinfo($redirectTarget, PATHINFO_FILENAME)) ?>"
                   class="form-control main white mb-lg-0" placeholder="Enter your email address"
                   data-rule="email" required>
          </div>
          <div class="col-lg-4 col-md-12">
            <div class="subscribe-button">
              <button type="submit" class="btn btn-main-md">Subscribe</button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>
