// Animation Library Integration and Custom Animations
// Using GSAP and AOS for enhanced UX

// Initialize AOS (Animate On Scroll)
document.addEventListener('DOMContentLoaded', function() {
  // Initialize AOS if available
  if (typeof AOS !== 'undefined') {
    AOS.init({
      duration: 800,
      easing: 'ease-out-cubic',
      once: true,
      offset: 50
    });
  }

  // Initialize GSAP animations
  initGSAPAnimations();

  // Initialize custom animations
  initCustomAnimations();
});

// GSAP Animation Functions
function initGSAPAnimations() {
  // Check if GSAP is loaded
  if (typeof gsap === 'undefined') {
    console.warn('GSAP not loaded. Some animations will be disabled.');
    return;
  }

  // Register ScrollTrigger if available
  if (typeof ScrollTrigger !== 'undefined') {
    gsap.registerPlugin(ScrollTrigger);
  }

  // Hero section animations
  gsap.from('.hero-content h1', {
    duration: 1,
    y: 50,
    opacity: 0,
    ease: 'power3.out'
  });

  gsap.from('.hero-content p', {
    duration: 1,
    y: 30,
    opacity: 0,
    delay: 0.3,
    ease: 'power3.out'
  });

  gsap.from('.hero-buttons .btn', {
    duration: 0.8,
    y: 20,
    opacity: 0,
    stagger: 0.2,
    delay: 0.6,
    ease: 'power3.out'
  });

  // Card animations with ScrollTrigger
  if (typeof ScrollTrigger !== 'undefined') {
    gsap.utils.toArray('.card').forEach((card, i) => {
      gsap.from(card, {
        scrollTrigger: {
          trigger: card,
          start: 'top 80%',
          end: 'bottom 20%',
          toggleActions: 'play none none reverse'
        },
        y: 50,
        opacity: 0,
        duration: 0.8,
        ease: 'power3.out',
        delay: i * 0.1
      });
    });

    // Gallery item animations
    gsap.utils.toArray('.gallery-item').forEach((item, i) => {
      gsap.from(item, {
        scrollTrigger: {
          trigger: item,
          start: 'top 85%',
          toggleActions: 'play none none reverse'
        },
        y: 60,
        opacity: 0,
        scale: 0.8,
        duration: 0.8,
        ease: 'back.out(1.7)',
        delay: i * 0.15
      });
    });

    // Testimonial card animations
    gsap.utils.toArray('.testimonial-card').forEach((card, i) => {
      gsap.from(card, {
        scrollTrigger: {
          trigger: card,
          start: 'top 80%',
          toggleActions: 'play none none reverse'
        },
        x: i % 2 === 0 ? -100 : 100,
        y: 50,
        opacity: 0,
        rotation: i % 2 === 0 ? -5 : 5,
        duration: 1,
        ease: 'power3.out',
        delay: i * 0.2
      });
    });

    // Rating stars animation
    gsap.utils.toArray('.testimonial-rating').forEach((rating) => {
      gsap.from(rating, {
        scrollTrigger: {
          trigger: rating,
          start: 'top 90%',
          toggleActions: 'play none none reverse'
        },
        scale: 0,
        rotation: 180,
        duration: 0.8,
        ease: 'back.out(1.7)',
        delay: 0.3
      });
    });

    // Footer section animations
    gsap.from('.footer-section', {
      scrollTrigger: {
        trigger: '.footer',
        start: 'top 80%',
        toggleActions: 'play none none reverse'
      },
      y: 50,
      opacity: 0,
      duration: 0.8,
      stagger: 0.2,
      ease: 'power3.out'
    });
  }

  // Form animations
  gsap.from('.form-container', {
    duration: 1,
    y: 30,
    opacity: 0,
    ease: 'power3.out'
  });

  gsap.from('.form-group', {
    duration: 0.6,
    y: 20,
    opacity: 0,
    stagger: 0.1,
    delay: 0.3,
    ease: 'power3.out'
  });

  // Button hover animations
  document.querySelectorAll('.btn').forEach(btn => {
    btn.addEventListener('mouseenter', function() {
      gsap.to(this, {
        scale: 1.05,
        duration: 0.3,
        ease: 'power2.out'
      });
    });

    btn.addEventListener('mouseleave', function() {
      gsap.to(this, {
        scale: 1,
        duration: 0.3,
        ease: 'power2.out'
      });
    });
  });

  // Image hover effects
  document.querySelectorAll('.card-image img').forEach(img => {
    img.addEventListener('mouseenter', function() {
      gsap.to(this, {
        scale: 1.1,
        duration: 0.5,
        ease: 'power2.out'
      });
    });

    img.addEventListener('mouseleave', function() {
      gsap.to(this, {
        scale: 1,
        duration: 0.5,
        ease: 'power2.out'
      });
    });
  });

  // Gallery image hover effects with overlay animation
  document.querySelectorAll('.gallery-item').forEach(item => {
    const overlay = item.querySelector('.gallery-overlay');
    if (overlay) {
      item.addEventListener('mouseenter', function() {
        gsap.to(overlay, {
          opacity: 1,
          scale: 1.05,
          duration: 0.4,
          ease: 'power2.out'
        });
      });

      item.addEventListener('mouseleave', function() {
        gsap.to(overlay, {
          opacity: 0,
          scale: 1,
          duration: 0.4,
          ease: 'power2.out'
        });
      });
    }
  });

  // Contact form input focus animations
  document.querySelectorAll('.contact-form input, .contact-form textarea').forEach(input => {
    input.addEventListener('focus', function() {
      gsap.to(this, {
        scale: 1.02,
        duration: 0.3,
        ease: 'power2.out'
      });
    });

    input.addEventListener('blur', function() {
      gsap.to(this, {
        scale: 1,
        duration: 0.3,
        ease: 'power2.out'
      });
    });
  });

  // Floating elements animation
  function createFloatingAnimation() {
    gsap.utils.toArray('.hero-float').forEach((float, i) => {
      gsap.to(float, {
        y: 'random(-20, 20)',
        x: 'random(-10, 10)',
        rotation: 'random(-5, 5)',
        duration: 'random(3, 6)',
        ease: 'power1.inOut',
        yoyo: true,
        repeat: -1,
        delay: i * 0.5
      });
    });
  }

  // Initialize floating animations after hero loads
  setTimeout(createFloatingAnimation, 1000);
}

// Custom Animation Functions
function initCustomAnimations() {
  // Loading animation for forms
  function showLoading(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="loading"></span> Memproses...';
    button.disabled = true;

    return function reset() {
      button.innerHTML = originalText;
      button.disabled = false;
    };
  }

  // Apply loading animation to all forms
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        const resetBtn = showLoading(submitBtn);

        // Reset after 3 seconds (for demo purposes)
        setTimeout(resetBtn, 3000);
      }
    });
  });

  // Smooth scroll for anchor links
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute('href'));
      if (target) {
        target.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });

  // Parallax effect for hero section
  window.addEventListener('scroll', function() {
    const scrolled = window.pageYOffset;
    const hero = document.querySelector('.hero');
    if (hero) {
      hero.style.transform = `translateY(${scrolled * 0.5}px)`;
    }
  });

  // Header scroll effect
  const header = document.querySelector('.header');
  if (header) {
    window.addEventListener('scroll', function() {
      if (window.scrollY > 100) {
        header.classList.add('scrolled');
      } else {
        header.classList.remove('scrolled');
      }
    });
  }

  // Intersection Observer for fade-in animations (fallback for AOS)
  if (!window.AOS && window.IntersectionObserver) {
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('animate-fade-in-up');
        }
      });
    }, observerOptions);

    document.querySelectorAll('.card, .section > *').forEach(el => {
      observer.observe(el);
    });
  }

  // Typing effect for hero text (optional)
  function typeWriter(element, text, speed = 50) {
    let i = 0;
    element.innerHTML = '';

    function type() {
      if (i < text.length) {
        element.innerHTML += text.charAt(i);
        i++;
        setTimeout(type, speed);
      }
    }

    type();
  }

  // Apply typing effect to hero title if desired
  const heroTitle = document.querySelector('.hero h1');
  if (heroTitle && heroTitle.dataset.type) {
    const originalText = heroTitle.textContent;
    heroTitle.textContent = '';
    setTimeout(() => {
      typeWriter(heroTitle, originalText);
    }, 500);
  }

  // Modal animations (if modals are used)
  function animateModal(modal, show = true) {
    if (typeof gsap !== 'undefined') {
      if (show) {
        gsap.fromTo(modal,
          { opacity: 0, scale: 0.8 },
          { opacity: 1, scale: 1, duration: 0.3, ease: 'power3.out' }
        );
      } else {
        gsap.to(modal, {
          opacity: 0,
          scale: 0.8,
          duration: 0.3,
          ease: 'power3.in',
          onComplete: () => modal.style.display = 'none'
        });
      }
    } else {
      // Fallback without GSAP
      modal.style.display = show ? 'block' : 'none';
    }
  }

  // Toast notifications animation
  function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} toast`;
    toast.innerHTML = `
      <span>${message}</span>
      <button onclick="this.parentElement.remove()" aria-label="Close">&times;</button>
    `;

    document.body.appendChild(toast);

    // Animate in
    if (typeof gsap !== 'undefined') {
      gsap.fromTo(toast,
        { y: -100, opacity: 0 },
        { y: 0, opacity: 1, duration: 0.5, ease: 'power3.out' }
      );

      // Auto remove after 5 seconds
      setTimeout(() => {
        gsap.to(toast, {
          y: -100,
          opacity: 0,
          duration: 0.5,
          ease: 'power3.in',
          onComplete: () => toast.remove()
        });
      }, 5000);
    } else {
      setTimeout(() => toast.remove(), 5000);
    }
  }

  // Make showToast globally available
  window.showToast = showToast;

  // Page transition effects
  function pageTransition(href) {
    if (typeof gsap !== 'undefined') {
      gsap.to('body', {
        opacity: 0,
        duration: 0.3,
        ease: 'power2.in',
        onComplete: () => window.location.href = href
      });
    } else {
      window.location.href = href;
    }
  }

  // Apply to navigation links
  document.querySelectorAll('.nav-links a:not([href^="#"])').forEach(link => {
    link.addEventListener('click', function(e) {
      e.preventDefault();
      pageTransition(this.href);
    });
  });
}

// Utility functions for animations
window.AnimationUtils = {
  // Fade in element
  fadeIn: function(element, duration = 0.5) {
    if (typeof gsap !== 'undefined') {
      gsap.to(element, {
        opacity: 1,
        duration: duration,
        ease: 'power2.out'
      });
    } else {
      element.style.opacity = '1';
    }
  },

  // Fade out element
  fadeOut: function(element, duration = 0.5) {
    if (typeof gsap !== 'undefined') {
      gsap.to(element, {
        opacity: 0,
        duration: duration,
        ease: 'power2.in'
      });
    } else {
      element.style.opacity = '0';
    }
  },

  // Slide in from direction
  slideIn: function(element, direction = 'up', duration = 0.5) {
    const directions = {
      up: { y: 50 },
      down: { y: -50 },
      left: { x: 50 },
      right: { x: -50 }
    };

    if (typeof gsap !== 'undefined') {
      gsap.fromTo(element,
        { ...directions[direction], opacity: 0 },
        { x: 0, y: 0, opacity: 1, duration: duration, ease: 'power3.out' }
      );
    } else {
      element.style.opacity = '1';
    }
  }
};

// Performance optimization: Debounce scroll events
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

// Apply debounced scroll handler
window.addEventListener('scroll', debounce(function() {
  // Scroll-based animations can be added here
}, 16)); // ~60fps
