(function ($) {
    'use strict';

    $(function () {
        // Screenshot / Speaker Slider
        if ($('.speaker-slider').length && $.fn.slick) {
            $('.speaker-slider').slick({
                slidesToShow: 3,
                centerMode: true,
                infinite: true,
                autoplay: true,
                arrows: true,
                responsive: [
                    { breakpoint: 1440, settings: { slidesToShow: 3 } },
                    { breakpoint: 768, settings: { slidesToShow: 2 } },
                    { breakpoint: 500, settings: { slidesToShow: 1 } }
                ]
            });
        }

        // Countdown Timer (Music Festival 2027)
        if ($('.timer').length && $.fn.syotimer) {
            $('.timer').syotimer({
                year: 2027,
                month: 1,
                day: 20,
                hour: 18,
                minute: 0
            });
        }

        // Scroll To Top
        $('.to-top').on('click', function (e) {
            e.preventDefault();
            $('html, body').animate({ scrollTop: 0 }, 'slow');
        });

        // Magnific Popup
        if ($('.image-popup').length && $.fn.magnificPopup) {
            $('.image-popup').magnificPopup({
                type: 'image',
                removalDelay: 160,
                callbacks: {
                    beforeOpen: function () {
                        this.st.image.markup = this.st.image.markup.replace('mfp-figure', 'mfp-figure mfp-with-anim');
                        this.st.mainClass = this.st.el.attr('data-effect');
                    }
                },
                closeOnContentClick: true,
                midClick: true,
                fixedContentPos: false,
                fixedBgPos: true
            });
        }

        // MixItUp Gallery Filter
        var containerEl = document.querySelector('.gallery-wrapper');
        if (containerEl && typeof mixitup === 'function') {
            mixitup(containerEl);
        }
    });
})(jQuery);
