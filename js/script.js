// ============================================
// BLUE WARDENS - MAIN JAVASCRIPT FILE
// Ocean Conservation | Stop Illegal Fishing
// Includes: Rain Effect, Hamburger Menu, Logout, Animations
// ============================================

// ============================================
// GLOBAL RAIN + LIGHTNING EFFECT
// Applies to ALL pages
// ============================================

function initRainEffect() {
    // Check if rain canvas already exists (avoid duplicates)
    if (document.getElementById('globalRainCanvas')) return;
    
    console.log('🌧️ Initializing Rain Effect...');
    
    // Create canvas element
    const rainCanvas = document.createElement('canvas');
    rainCanvas.id = 'globalRainCanvas';
    rainCanvas.style.position = 'fixed';
    rainCanvas.style.top = '0';
    rainCanvas.style.left = '0';
    rainCanvas.style.width = '100%';
    rainCanvas.style.height = '100%';
    rainCanvas.style.pointerEvents = 'none';
    rainCanvas.style.zIndex = '9999';
    document.body.appendChild(rainCanvas);
    
    // Create lightning flash div
    const lightningFlash = document.createElement('div');
    lightningFlash.id = 'globalLightningFlash';
    lightningFlash.style.position = 'fixed';
    lightningFlash.style.top = '0';
    lightningFlash.style.left = '0';
    lightningFlash.style.width = '100%';
    lightningFlash.style.height = '100%';
    lightningFlash.style.backgroundColor = 'white';
    lightningFlash.style.pointerEvents = 'none';
    lightningFlash.style.zIndex = '9998';
    lightningFlash.style.opacity = '0';
    document.body.appendChild(lightningFlash);
    
    // Set canvas dimensions
    rainCanvas.width = window.innerWidth;
    rainCanvas.height = window.innerHeight;
    
    const ctx = rainCanvas.getContext('2d');
    
    // Rain settings
    let raindrops = [];
    const RAIN_COUNT = 180;
    const WIND = 2;
    
    class Raindrop {
        constructor() {
            this.x = Math.random() * rainCanvas.width;
            this.y = Math.random() * rainCanvas.height;
            this.length = Math.random() * 18 + 12;
            this.speed = Math.random() * 9 + 6;
            this.opacity = Math.random() * 0.5 + 0.2;
            this.windOffset = (Math.random() - 0.5) * WIND;
            this.thickness = Math.random() * 1.2 + 0.8;
        }
        
        draw() {
            ctx.beginPath();
            ctx.moveTo(this.x, this.y);
            ctx.lineTo(this.x + this.windOffset, this.y + this.length);
            ctx.strokeStyle = `rgba(0, 212, 255, ${this.opacity})`;
            ctx.lineWidth = this.thickness;
            ctx.stroke();
        }
        
        update() {
            this.y += this.speed;
            this.x += this.windOffset;
            
            if (this.y > rainCanvas.height) {
                this.y = -this.length;
                this.x = Math.random() * rainCanvas.width;
            }
            if (this.x > rainCanvas.width) this.x = 0;
            if (this.x < 0) this.x = rainCanvas.width;
        }
    }
    
    // Initialize raindrops
    for (let i = 0; i < RAIN_COUNT; i++) {
        raindrops.push(new Raindrop());
    }
    
    // Lightning effect
    function createLightning() {
        const intensity = Math.random() * 0.3 + 0.2;
        lightningFlash.style.backgroundColor = `rgba(255, 255, 255, ${intensity})`;
        lightningFlash.style.opacity = '1';
        
        setTimeout(() => {
            lightningFlash.style.opacity = '0';
        }, 70);
        
        // Secondary flicker
        if (Math.random() > 0.8) {
            setTimeout(() => {
                lightningFlash.style.backgroundColor = `rgba(255, 255, 255, ${intensity * 0.5})`;
                lightningFlash.style.opacity = '1';
                setTimeout(() => {
                    lightningFlash.style.opacity = '0';
                }, 40);
            }, 120);
        }
    }
    
    // Schedule random lightning
    function scheduleLightning() {
        const delay = Math.random() * 12000 + 6000;
        setTimeout(() => {
            createLightning();
            scheduleLightning();
        }, delay);
    }
    
    scheduleLightning();
    
    // Animation loop
    function animateRain() {
        ctx.clearRect(0, 0, rainCanvas.width, rainCanvas.height);
        for (let drop of raindrops) {
            drop.draw();
            drop.update();
        }
        requestAnimationFrame(animateRain);
    }
    
    animateRain();
    
    // Handle window resize
    window.addEventListener('resize', () => {
        rainCanvas.width = window.innerWidth;
        rainCanvas.height = window.innerHeight;
        raindrops = [];
        for (let i = 0; i < RAIN_COUNT; i++) {
            raindrops.push(new Raindrop());
        }
    });
    
    console.log('✅ Rain Effect Activated on ALL pages! ' + RAIN_COUNT + ' raindrops falling');
}

// ============================================
// MAIN INITIALIZATION
// ============================================

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // MOBILE MENU TOGGLE (Hamburger Menu)
    // ========================================
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.querySelector('.nav-links');
    
    if (hamburger && navLinks) {
        hamburger.addEventListener('click', function() {
            if (navLinks.style.display === 'flex') {
                navLinks.style.display = 'none';
            } else {
                navLinks.style.display = 'flex';
                navLinks.style.flexDirection = 'column';
                navLinks.style.position = 'absolute';
                navLinks.style.top = '70px';
                navLinks.style.left = '0';
                navLinks.style.width = '100%';
                navLinks.style.backgroundColor = '#0a1928';
                navLinks.style.padding = '20px';
                navLinks.style.gap = '15px';
                navLinks.style.zIndex = '1000';
            }
        });
    }

    // ========================================
    // LOGOUT FUNCTIONALITY
    // ========================================
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            localStorage.removeItem('isLoggedIn');
            localStorage.removeItem('userRole');
            localStorage.removeItem('loginPassword');
            window.location.href = 'dashboard.php';
        });
    }

    // ========================================
    // NEWSLETTER FORM HANDLER
    // ========================================
    const newsletterForm = document.getElementById('footerNewsletter');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const emailInput = this.querySelector('input[type="email"]');
            const email = emailInput.value.trim();
            
            if (email && isValidEmail(email)) {
                alert('✨ Thanks for joining! Check your inbox for ocean updates.');
                emailInput.value = '';
            } else {
                alert('⚠️ Please enter a valid email address.');
            }
        });
    }

    // ========================================
    // CONTACT FORM HANDLER
    // ========================================
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const name = document.getElementById('contactName')?.value.trim();
            const email = document.getElementById('contactEmail')?.value.trim();
            const message = document.getElementById('contactMessage')?.value.trim();
            
            if (!name) {
                alert('Please enter your name.');
                return;
            }
            if (!email || !isValidEmail(email)) {
                alert('Please enter a valid email address.');
                return;
            }
            if (!message) {
                alert('Please enter your message.');
                return;
            }
            
            alert(`Thank you ${name}! Your message has been sent. We'll respond within 48 hours. 🌊`);
            contactForm.reset();
        });
    }

    // ========================================
    // REGISTER FORM HANDLER
    // ========================================
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const name = document.getElementById('regName')?.value.trim();
            const email = document.getElementById('regEmail')?.value.trim();
            const password = document.getElementById('regPassword')?.value.trim();
            const location = document.getElementById('regLocation')?.value.trim();
            
            if (!name || !email || !password || !location) {
                alert('⚠️ Please fill in all fields.');
                return;
            }
            
            if (!isValidEmail(email)) {
                alert('⚠️ Please enter a valid email address.');
                return;
            }
            
            if (password.length < 6) {
                alert('⚠️ Password must be at least 6 characters.');
                return;
            }
            
            alert(`✅ Thank you ${name}! You are now registered as a volunteer monitor.`);
            registerForm.reset();
        });
    }

    // ========================================
    // EMAIL VALIDATION FUNCTION
    // ========================================
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    // ========================================
    // SCROLL REVEAL ANIMATIONS
    // ========================================
    const revealElements = document.querySelectorAll('.feature-card, .solution-block, .chart-card, .insight-card, .about-text, .hotspot-card');
    
    const revealOnScroll = () => {
        revealElements.forEach((element, index) => {
            const elementTop = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            
            if (elementTop < windowHeight - 80) {
                element.style.opacity = '1';
                element.style.transform = 'translateY(0)';
                element.style.transition = `opacity 0.5s ease ${index * 0.05}s, transform 0.5s ease ${index * 0.05}s`;
            }
        });
    };
    
    // Set initial styles
    revealElements.forEach(element => {
        element.style.opacity = '0';
        element.style.transform = 'translateY(30px)';
    });
    
    window.addEventListener('load', revealOnScroll);
    window.addEventListener('scroll', revealOnScroll);

    // ========================================
    // ADD CSS ANIMATIONS TO DOCUMENT
    // ========================================
    const animationStyles = document.createElement('style');
    animationStyles.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(animationStyles);

    // ========================================
    // HOVER EFFECT ON STAT BUBBLES
    // ========================================
    const statBubbles = document.querySelectorAll('.stat-bubble');
    statBubbles.forEach(bubble => {
        bubble.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px) scale(1.05)';
            this.style.transition = 'all 0.3s ease';
        });
        bubble.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
        });
    });

    // ========================================
    // SCROLL TO TOP BUTTON
    // ========================================
    const scrollTopBtn = document.createElement('button');
    scrollTopBtn.innerHTML = '↑';
    scrollTopBtn.style.position = 'fixed';
    scrollTopBtn.style.bottom = '30px';
    scrollTopBtn.style.left = '30px';
    scrollTopBtn.style.width = '45px';
    scrollTopBtn.style.height = '45px';
    scrollTopBtn.style.borderRadius = '50%';
    scrollTopBtn.style.background = 'linear-gradient(135deg, #00d4ff, #0088aa)';
    scrollTopBtn.style.color = '#0a1928';
    scrollTopBtn.style.border = 'none';
    scrollTopBtn.style.cursor = 'pointer';
    scrollTopBtn.style.fontSize = '24px';
    scrollTopBtn.style.fontWeight = 'bold';
    scrollTopBtn.style.opacity = '0';
    scrollTopBtn.style.visibility = 'hidden';
    scrollTopBtn.style.transition = 'all 0.3s ease';
    scrollTopBtn.style.zIndex = '999';
    scrollTopBtn.style.boxShadow = '0 5px 15px rgba(0,0,0,0.2)';
    
    scrollTopBtn.addEventListener('mouseenter', () => {
        scrollTopBtn.style.transform = 'translateY(-3px)';
        scrollTopBtn.style.background = 'linear-gradient(135deg, #33ddff, #00d4ff)';
    });
    scrollTopBtn.addEventListener('mouseleave', () => {
        scrollTopBtn.style.transform = 'translateY(0)';
        scrollTopBtn.style.background = 'linear-gradient(135deg, #00d4ff, #0088aa)';
    });
    
    scrollTopBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
    
    document.body.appendChild(scrollTopBtn);
    
    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            scrollTopBtn.style.opacity = '1';
            scrollTopBtn.style.visibility = 'visible';
        } else {
            scrollTopBtn.style.opacity = '0';
            scrollTopBtn.style.visibility = 'hidden';
        }
    });

    // ========================================
    // IMAGE ERROR HANDLING (Fallbacks)
    // ========================================
    const allImages = document.querySelectorAll('img');
    allImages.forEach(img => {
        img.addEventListener('error', function() {
            if (!this.hasAttribute('data-fallback')) {
                this.setAttribute('data-fallback', 'true');
                this.src = 'https://placehold.co/800x500/0A1A2F/00d4ff?text=Blue+Wardens';
            }
        });
    });

    // ========================================
    // FORM INPUT FOCUS EFFECTS
    // ========================================
    const allInputs = document.querySelectorAll('input, textarea, select');
    allInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.style.borderColor = '#00d4ff';
            this.style.boxShadow = '0 0 8px rgba(0, 212, 255, 0.3)';
            this.style.transition = 'all 0.3s ease';
        });
        input.addEventListener('blur', function() {
            this.style.borderColor = '';
            this.style.boxShadow = '';
        });
    });

    // ========================================
    // CONSOLE WELCOME MESSAGE
    // ========================================
    console.log('%c🌊 BLUE WARDENS - Ocean Conservation Initiative 🌊', 'color: #00d4ff; font-size: 16px; font-weight: bold;');
    console.log('%c⚓ Protecting our oceans from illegal fishing', 'color: #E2E8F0; font-size: 12px;');
    console.log('%c✅ Website loaded successfully | Rain effect active!', 'color: #4CAF50; font-size: 12px;');
});

// ============================================
// INITIALIZE RAIN EFFECT (Runs immediately)
// ============================================
// Start rain effect as soon as possible
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initRainEffect);
} else {
    initRainEffect();
}

// Also ensure rain effect runs after any dynamic content loads
window.addEventListener('load', function() {
    // Make sure rain canvas is on top of everything
    const rainCanvas = document.getElementById('globalRainCanvas');
    if (rainCanvas) {
        rainCanvas.style.zIndex = '9999';
    }
    console.log('🌧️ Rain effect confirmed running');
});