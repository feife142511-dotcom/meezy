/**
 * Meezy Responsive JavaScript
 * Mobile Menu & Dashboard Sidebar Toggle
 */

(function() {
    'use strict';
    
    // ========================================
    // Mobile Navigation Toggle
    // ========================================
    
    function initMobileMenu() {
        const navbarToggle = document.querySelector('.navbar-toggle');
        const navbarMenu = document.querySelector('.navbar-menu');
        const body = document.body;
        
        if (navbarToggle && navbarMenu) {
            navbarToggle.addEventListener('click', function() {
                // Toggle menu
                navbarMenu.classList.toggle('active');
                navbarToggle.classList.toggle('active');
                
                // Prevent body scroll when menu is open
                if (navbarMenu.classList.contains('active')) {
                    body.style.overflow = 'hidden';
                } else {
                    body.style.overflow = '';
                }
            });
            
            // Close menu when clicking outside
            document.addEventListener('click', function(event) {
                if (!navbarToggle.contains(event.target) && !navbarMenu.contains(event.target)) {
                    navbarMenu.classList.remove('active');
                    navbarToggle.classList.remove('active');
                    body.style.overflow = '';
                }
            });
            
            // Close menu when clicking on a link
            const navLinks = navbarMenu.querySelectorAll('a');
            navLinks.forEach(function(link) {
                link.addEventListener('click', function() {
                    navbarMenu.classList.remove('active');
                    navbarToggle.classList.remove('active');
                    body.style.overflow = '';
                });
            });
        }
    }
    
    // ========================================
    // Dashboard Sidebar Toggle
    // ========================================
    
    function initDashboardSidebar() {
        // Create toggle button if not exists
        let sidebarToggle = document.querySelector('.sidebar-toggle');
        
        if (!sidebarToggle && document.querySelector('.sidebar')) {
            sidebarToggle = document.createElement('button');
            sidebarToggle.className = 'sidebar-toggle';
            sidebarToggle.innerHTML = '<i class="fas fa-bars"></i>';
            sidebarToggle.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 10000;
                background: var(--primary);
                color: white;
                border: none;
                width: 45px;
                height: 45px;
                border-radius: 50%;
                cursor: pointer;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                display: none;
            `;
            
            // For RTL
            if (document.body.classList.contains('rtl')) {
                sidebarToggle.style.right = '20px';
                sidebarToggle.style.left = 'auto';
            } else {
                sidebarToggle.style.left = '20px';
                sidebarToggle.style.right = 'auto';
            }
            
            document.body.appendChild(sidebarToggle);
            
            // Show button on mobile
            if (window.innerWidth < 992) {
                sidebarToggle.style.display = 'block';
            }
        }
        
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.querySelector('.main-content');
        
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                
                // Add overlay
                let overlay = document.querySelector('.sidebar-overlay');
                if (!overlay) {
                    overlay = document.createElement('div');
                    overlay.className = 'sidebar-overlay';
                    overlay.style.cssText = `
                        position: fixed;
                        top: 0;
                        left: 0;
                        width: 100%;
                        height: 100%;
                        background: rgba(0,0,0,0.5);
                        z-index: 99;
                        display: none;
                    `;
                    document.body.appendChild(overlay);
                    
                    overlay.addEventListener('click', function() {
                        sidebar.classList.remove('active');
                        overlay.style.display = 'none';
                    });
                }
                
                if (sidebar.classList.contains('active')) {
                    overlay.style.display = 'block';
                } else {
                    overlay.style.display = 'none';
                }
            });
        }
        
        // Handle window resize
        window.addEventListener('resize', function() {
            if (sidebarToggle) {
                if (window.innerWidth < 992) {
                    sidebarToggle.style.display = 'block';
                } else {
                    sidebarToggle.style.display = 'none';
                    sidebar.classList.remove('active');
                    const overlay = document.querySelector('.sidebar-overlay');
                    if (overlay) {
                        overlay.style.display = 'none';
                    }
                }
            }
        });
    }
    
    // ========================================
    // Sticky Navbar on Scroll
    // ========================================
    
    function initStickyNavbar() {
        const navbar = document.querySelector('.navbar');
        let lastScroll = 0;
        
        if (navbar) {
            window.addEventListener('scroll', function() {
                const currentScroll = window.pageYOffset;
                
                // Add scrolled class
                if (currentScroll > 100) {
                    navbar.classList.add('scrolled');
                } else {
                    navbar.classList.remove('scrolled');
                }
                
                // Hide on scroll down, show on scroll up
                if (currentScroll > lastScroll && currentScroll > 500) {
                    navbar.classList.add('scroll-down');
                    navbar.classList.remove('scroll-up');
                } else {
                    navbar.classList.add('scroll-up');
                    navbar.classList.remove('scroll-down');
                }
                
                lastScroll = currentScroll;
            });
        }
    }
    
    // ========================================
    // Scroll to Top Button
    // ========================================
    
    function initScrollToTop() {
        let scrollBtn = document.querySelector('.scroll-to-top');
        
        if (!scrollBtn) {
            scrollBtn = document.createElement('button');
            scrollBtn.className = 'scroll-to-top';
            scrollBtn.innerHTML = '<i class="fas fa-arrow-up"></i>';
            scrollBtn.setAttribute('aria-label', 'Scroll to top');
            document.body.appendChild(scrollBtn);
        }
        
        // Show/hide button
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollBtn.classList.add('show');
            } else {
                scrollBtn.classList.remove('show');
            }
        });
        
        // Scroll to top on click
        scrollBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
    
    // ========================================
    // Fix iOS 100vh Issue
    // ========================================
    
    function fixIOSHeight() {
        // Fix 100vh on iOS
        const setViewportHeight = function() {
            const vh = window.innerHeight * 0.01;
            document.documentElement.style.setProperty('--vh', `${vh}px`);
        };
        
        setViewportHeight();
        window.addEventListener('resize', setViewportHeight);
        window.addEventListener('orientationchange', setViewportHeight);
    }
    
    // ========================================
    // Prevent iOS Zoom on Input Focus
    // ========================================
    
    function preventIOSZoom() {
        const addMaximumScaleToMetaViewport = function() {
            const el = document.querySelector('meta[name=viewport]');
            
            if (el !== null) {
                let content = el.getAttribute('content');
                const re = /maximum\-scale=[0-9\.]+/g;
                
                if (re.test(content)) {
                    content = content.replace(re, 'maximum-scale=1.0');
                } else {
                    content = [content, 'maximum-scale=1.0'].join(', ');
                }
                
                el.setAttribute('content', content);
            }
        };
        
        const disableIosTextFieldZoom = addMaximumScaleToMetaViewport;
        
        const checkIsIOS = function() {
            return /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
        };
        
        if (checkIsIOS()) {
            disableIosTextFieldZoom();
        }
    }
    
    // ========================================
    // Image Lazy Loading
    // ========================================
    
    function initLazyLoading() {
        const images = document.querySelectorAll('img[data-src]');
        
        const imageObserver = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    imageObserver.unobserve(img);
                }
            });
        });
        
        images.forEach(function(img) {
            imageObserver.observe(img);
        });
    }
    
    // ========================================
    // Touch Swipe for Sidebar (Mobile)
    // ========================================
    
    function initSwipeGesture() {
        const sidebar = document.querySelector('.sidebar');
        if (!sidebar) return;
        
        let touchStartX = 0;
        let touchEndX = 0;
        
        sidebar.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        }, false);
        
        sidebar.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, false);
        
        function handleSwipe() {
            const isRTL = document.body.classList.contains('rtl');
            
            if (isRTL) {
                // Swipe left to close (RTL)
                if (touchEndX < touchStartX - 50) {
                    sidebar.classList.remove('active');
                    const overlay = document.querySelector('.sidebar-overlay');
                    if (overlay) overlay.style.display = 'none';
                }
            } else {
                // Swipe right to close (LTR)
                if (touchEndX > touchStartX + 50) {
                    sidebar.classList.remove('active');
                    const overlay = document.querySelector('.sidebar-overlay');
                    if (overlay) overlay.style.display = 'none';
                }
            }
        }
    }
    
    // ========================================
    // Initialize All Functions
    // ========================================
    
    function init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                initMobileMenu();
                initDashboardSidebar();
                initStickyNavbar();
                initScrollToTop();
                fixIOSHeight();
                preventIOSZoom();
                initLazyLoading();
                initSwipeGesture();
            });
        } else {
            initMobileMenu();
            initDashboardSidebar();
            initStickyNavbar();
            initScrollToTop();
            fixIOSHeight();
            preventIOSZoom();
            initLazyLoading();
            initSwipeGesture();
        }
    }
    
    // Start
    init();
    
})();