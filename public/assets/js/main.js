(function ($) {
    $(document).ready(function () {
        // code goes here
        $(".category-select-box select.category-select").niceSelect();

        // Background image area start here ***
        $("[data-background]").each(function () {
            $(this).css({
                "background-image":
                    "url(" + $(this).attr("data-background") + ")",
                "background-size": "cover",
                "background-position": "center center",
                "background-repeat": "no-repeat",
            });
        });

        // Background image area end here ***

        // home banner course slider start

        var swiper = new Swiper(".home-banner-slider", {
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            spaceBetween: 30,
            speed: 800,
            loop: true,
            pagination: {
                el: ".swiper-pagination",
                clickable: true,
            },
        });

        // home banner course slider end

        // home popup video start
        $(".popup-youtube").magnificPopup({
            disableOn: 700,
            type: "iframe",
            mainClass: "mfp-fade",
            removalDelay: 160,
            preloader: false,

            fixedContentPos: false,
        });
        // home popup video ends

        // hsc slider start here
        var swiper = new Swiper(".hsc-slider", {
            // autoHeight: true,
            slidesPerView: 1,
            autoplay: {
                delay: 5000,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            spaceBetween: 20,
            speed: 800,
            loop: true,
            pagination: {
                el: ".swiper-pagination",
                clickable: true,
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                },
                768: {
                    slidesPerView: 4,
                },
                1024: {
                    slidesPerView: 3.3,
                },
            },
        });
        // hsc slider ends

        // skill tab slider start here

        var swiper = new Swiper(".skill-tab-slider", {
            slidesPerView: 1,
            spaceBetween: 20,
            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev",
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                },
                768: {
                    slidesPerView: 3,
                },
                992: {
                    slidesPerView: 4,
                },
                1200: {
                    slidesPerView: 4.3,
                },
                1366: {
                    slidesPerView: 5.1,
                },
                1440: {
                    slidesPerView: 5.3,
                },
            },
        });
        // skill tab slider ends

        // linked-course slider start here
        var swiper = new Swiper(".linked-course-slider", {
            // autoHeight: true,
            slidesPerView: 1,
            spaceBetween: 20,
            speed: 800,
            loop: false,
            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev",
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                },
                768: {
                    slidesPerView: 3,
                },
                1024: {
                    slidesPerView: 3.5,
                },
                1200: {
                    slidesPerView: 4,
                },
                1366: {
                    slidesPerView: 4.1,
                },
                1440: {
                    slidesPerView: 4.3,
                },
            },
        });
        // linked-course slider ends

        // linked-course slider start here
        var swiper = new Swiper(".job-preparation-slider", {
            autoHeight: true,
            slidesPerView: 1,
            spaceBetween: 20,
            speed: 800,
            loop: false,
            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev",
            },
            breakpoints: {
                640: {
                    slidesPerView: 2,
                },
                768: {
                    slidesPerView: 3,
                },
                1024: {
                    slidesPerView: 3,
                },
                1200: {
                    slidesPerView: 4,
                },
                1366: {
                    slidesPerView: 4,
                },
                1440: {
                    slidesPerView: 4,
                },
            },
        });
        // linked-course slider ends

        // testimonial slider start here
        var swiper = new Swiper(".testimonial-slider", {
            autoHeight: true,
            slidesPerView: 1,
            spaceBetween: 20,
            speed: 5000,
            loop: true,
            autoplay: {
                delay: 0,
                disableOnInteraction: false,
                pauseOnMouseEnter: true,
            },
            navigation: {
                nextEl: ".swiper-button-next",
                prevEl: ".swiper-button-prev",
            },
            breakpoints: {
                0: {
                    slidesPerView: 1,
                },
                640: {
                    slidesPerView: 1.5,
                },
                768: {
                    slidesPerView: 2,
                },
                1024: {
                    slidesPerView: 2.1,
                },
                1200: {
                    slidesPerView: 2.5,
                },
                1366: {
                    slidesPerView: 3,
                },
                1440: {
                    slidesPerView: 3,
                },
            },
        });
        // testimonial slider ends

        // counter start

        function isElementInViewport(el) {
            var rect = el.getBoundingClientRect();
            return (
                rect.top >= 0 &&
                rect.top <=
                    (window.innerHeight ||
                        document.documentElement.clientHeight)
            );
        }

        function animateCounter($element) {
            $element.each(function () {
                if (!$(this).hasClass("animated")) {
                    $(this).addClass("animated");
                    $(this)
                        .prop("Counter", 0)
                        .animate(
                            {
                                Counter: $(this).data("count"),
                            },
                            {
                                duration: 2000,
                                easing: "swing",
                                step: function (now) {
                                    $(this).text(Math.ceil(now) + "+");
                                },
                                complete: function () {
                                    $(this).text($(this).data("count") + "+");
                                },
                            }
                        );
                }
            });
        }

        function checkCounterVisibility() {
            $(".single-counter-box").each(function () {
                if (isElementInViewport(this)) {
                    animateCounter($(this).find(".count"));
                }
            });
        }
        $(window).on("scroll resize", checkCounterVisibility);
        checkCounterVisibility();
        // counter ends

        // copyright year auto update start
        window.addEventListener("load", function () {
            document.getElementById("year").textContent =
                new Date().getFullYear();
        });
        // copyright year auto update start

        // header sticky jquery start
        $(window).scroll(function () {
            var navbar = $("#main-header");
            if ($(window).scrollTop() >= 110) {
                navbar.addClass("sticky");
            } else {
                navbar.removeClass("sticky");
            }
        });
        // header sticky jquery ends here

        // make top header sticky
        $(window).scroll(function () {
            var topheader = $(".top-header-main");
            if ($(window).scrollTop() >= 110) {
                topheader.addClass("sticky-top-header");
            } else {
                topheader.removeClass("sticky-top-header");
            }
        });
        // make top header sticky ends here

        // toggle .header-bar menu

        function setMobileMenu(open) {
            var $bar = $(".header-bar");
            var $menu = $("#targetElement");
            if (open) {
                // Start the menu at the bottom of the header, 1px under it so no gap shows
                var top = $(".top-header-main")[0].getBoundingClientRect().bottom;
                $menu[0].style.setProperty("--menu-top", Math.max(0, Math.floor(top) - 1) + "px");
            }
            $bar.toggleClass("active", open).attr("aria-expanded", open);
            $("html").toggleClass("mobile-menu-open", open);
            $menu.toggleClass("is-open", open); // animated in style.css
        }
        $(document).on("click", ".header-bar", function () {
            setMobileMenu(!$(this).hasClass("active"));
        });
        $(document).on("keydown", function (e) {
            if (e.key === "Escape" && $(".header-bar").hasClass("active")) {
                setMobileMenu(false);
                $(".header-bar").trigger("focus");
            }
        });
        // toggle .header-bar menu ends here

        // Menu item with links under it: first tap opens them, next tap closes
        $("#targetElement li > ul").wrap('<div class="sub-wrap"></div>');
        $("#targetElement li")
            .has("ul")
            .children("a")
            .attr("aria-expanded", "false")
            .on("click", function (e) {
                e.preventDefault();

                var $li = $(this).parent();
                var open = !$li.hasClass("active");

                $li.siblings(".active")
                    .removeClass("active")
                    .children("a").attr("aria-expanded", "false");

                $li.toggleClass("active", open);
                $(this).attr("aria-expanded", open);
            });
    });
})(jQuery);
