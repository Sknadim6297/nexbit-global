const menuToggle = document.getElementById("menuToggle");
const navbar = document.getElementById("navbar");

menuToggle.addEventListener("click", function () {
  const isOpen = navbar.classList.toggle("show");
  menuToggle.innerHTML = isOpen
    ? '<i class="bi bi-x-lg"></i>'
    : '<i class="bi bi-list"></i>';
  menuToggle.setAttribute("aria-expanded", isOpen);
});

document.querySelectorAll(".navbar a").forEach(function (link) {
  link.addEventListener("click", function () {
    navbar.classList.remove("show");
    menuToggle.innerHTML = '<i class="bi bi-list"></i>';
    menuToggle.setAttribute("aria-expanded", "false");
  });
});



document.addEventListener("DOMContentLoaded", function () {

    const slider = document.querySelector(".hero-slider");
    if (!slider) return;

    const slides = slider.querySelectorAll(".hero-slide");
    const dots = slider.querySelectorAll(".hero-dot");

    const nextBtn = slider.querySelector(".next-slide");
    const prevBtn = slider.querySelector(".prev-slide");

    let currentSlide = 0;
    let autoSlide;

    function showSlide(index) {

        slides[currentSlide].classList.remove("active");
        dots[currentSlide].classList.remove("active");

        currentSlide = (index + slides.length) % slides.length;

        slides[currentSlide].classList.add("active");
        dots[currentSlide].classList.add("active");
    }

    function startAutoSlide() {
        clearInterval(autoSlide);
        autoSlide = setInterval(function () {
            showSlide(currentSlide + 1);
        }, 5000);
    }

    nextBtn.addEventListener("click", function () {
        showSlide(currentSlide + 1);
        startAutoSlide();
    });

    prevBtn.addEventListener("click", function () {
        showSlide(currentSlide - 1);
        startAutoSlide();
    });

    dots.forEach(function (dot, index) {
        dot.addEventListener("click", function () {
            showSlide(index);
            startAutoSlide();
        });
    });

    startAutoSlide();

});
