/**
 * JavaScript for Westface Child Theme
 * Handles desktop and mobile menu functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Monkey-patch setAttribute/removeAttribute and CSSStyleDeclaration.cssText setter to detect who writes style attribute directly
    try {
        (function() {
            const origSetAttribute = Element.prototype.setAttribute;
            Element.prototype.setAttribute = function(name, value) {
                if (String(name).toLowerCase() === 'style') {
                    // setAttribute(style) called - no-op log removed
                }
                return origSetAttribute.apply(this, arguments);
            };

            const origRemoveAttribute = Element.prototype.removeAttribute;
            Element.prototype.removeAttribute = function(name) {
                if (String(name).toLowerCase() === 'style') {
                    // removeAttribute(style) called - no-op log removed
                }
                return origRemoveAttribute.apply(this, arguments);
            };

            const cssTextDesc = Object.getOwnPropertyDescriptor(CSSStyleDeclaration.prototype, 'cssText');
            if (cssTextDesc && cssTextDesc.set) {
                const origCssTextSetter = cssTextDesc.set;
                Object.defineProperty(CSSStyleDeclaration.prototype, 'cssText', {
                    set: function(val) {
                        try {
                            // this.ownerElement exists in some browsers
                            // cssText setter called - no-op log removed
                        } catch (e) {}
                        return origCssTextSetter.call(this, val);
                    },
                    get: cssTextDesc.get,
                    configurable: true,
                    enumerable: true
                });
            }
        })();
        } catch (err) {
            // failed to install monkey-patches
        }
    // Instrument sub-menu inline style changes to help identify which script mutates them
    function attachStyleInstrumentationToSubmenu(subMenu) {
        if (!subMenu || subMenu.__wfStyleWatched) return;
        try {
            const s = subMenu.style;
            if (!s) return;

            // wrap setProperty
            if (!s._wf_orig_setProperty) {
                s._wf_orig_setProperty = s.setProperty.bind(s);
                s.setProperty = function(prop, val, priority) {
                    if (prop === 'height' || prop === 'max-height' || prop === 'display' || prop === 'visibility' || prop === 'opacity') {
                        // style.setProperty called - no-op log removed
                    }
                    return s._wf_orig_setProperty(prop, val, priority);
                };
            }

            // wrap removeProperty
            if (!s._wf_orig_removeProperty) {
                s._wf_orig_removeProperty = s.removeProperty.bind(s);
                s.removeProperty = function(prop) {
                    if (prop === 'height' || prop === 'max-height' || prop === 'display' || prop === 'visibility' || prop === 'opacity') {
                        // style.removeProperty called - no-op log removed
                    }
                    return s._wf_orig_removeProperty(prop);
                };
            }

            subMenu.__wfStyleWatched = true;
        } catch (err) {
            // ignore instrumentation errors
        }
    }

    // Attach to existing sub-menus
    document.querySelectorAll('.sub-menu').forEach(function(sm) { attachStyleInstrumentationToSubmenu(sm); });

    // Watch for dynamically added sub-menus
    try {
        const mo = new MutationObserver(function(muts) {
            muts.forEach(function(m) {
                m.addedNodes && m.addedNodes.forEach(function(node) {
                    try {
                        if (node.nodeType !== 1) return;
                        if (node.classList && node.classList.contains('sub-menu')) {
                            attachStyleInstrumentationToSubmenu(node);
                            // also observe attribute changes to catch direct style assignments
                            try { attachStyleAttributeObserver(node); } catch (e) {}
                        } else if (node.querySelectorAll) {
                            node.querySelectorAll('.sub-menu').forEach(function(sm) { attachStyleInstrumentationToSubmenu(sm); });
                            node.querySelectorAll('.sub-menu').forEach(function(sm) { try { attachStyleAttributeObserver(sm); } catch (e) {} });
                        }
                    } catch (e) {}
                });
            });
        });
        mo.observe(document.body, { childList: true, subtree: true });
    } catch (err) {}

    // Observe attribute changes (style attribute) on existing sub-menus to detect direct assignments like el.style.height = '...'
    function attachStyleAttributeObserver(subMenu) {
        if (!subMenu || subMenu.__wfAttrObserver) return;
        try {
            const attrMo = new MutationObserver(function(muts) {
                muts.forEach(function(m) {
                        if (m.attributeName === 'style') {
                            // style attribute changed on element - no-op log removed
                        }
                });
            });
            attrMo.observe(subMenu, { attributes: true, attributeFilter: ['style'], attributeOldValue: true });
            subMenu.__wfAttrObserver = attrMo;
        } catch (err) {}
    }

    // attach attribute observers to existing sub-menus
    document.querySelectorAll('.sub-menu').forEach(function(sm) { try { attachStyleAttributeObserver(sm); } catch (e) {} });
    const menuToggle = document.querySelector('.menu-toggle');
    const mainMenuContainer = document.querySelector('.main-menu-container');
    const menuItemsWithChildren = document.querySelectorAll('.menu-item-has-children');
    
    menuItemsWithChildren.forEach(function(item) {
        const subMenu = item.querySelector('.sub-menu');
        const parentSubMenu = item.parentNode.closest('.sub-menu');
        const isSecondLevel = parentSubMenu !== null;
        
        // Desktop behavior
        if (!isSecondLevel) {
            // First level items - hover to show second level
            item.addEventListener('mouseenter', function() {
                if (window.innerWidth > 991) {
                    this.classList.add('hover');
                }
            });
            
            item.addEventListener('mouseleave', function() {
                if (window.innerWidth > 991) {
                    this.classList.remove('hover');
                }
            });
        } else {
            // Second level items - hover to show third level
            item.addEventListener('mouseenter', function() {
                if (window.innerWidth > 991) {
                    this.classList.add('hover');
                }
            });
            
            item.addEventListener('mouseleave', function() {
                if (window.innerWidth > 991) {
                    this.classList.remove('hover');
                }
            });
        }
        
        // Mobile behavior - create toggle buttons
        const submenuToggle = document.createElement('span');
        submenuToggle.className = 'submenu-toggle';
        submenuToggle.innerHTML = '<i class="fas fa-chevron-down"></i>';
        
        const itemLink = item.querySelector('a');
        if (itemLink) {
            itemLink.appendChild(submenuToggle);
        }
        
        submenuToggle.addEventListener('click', function(e) {
            if (window.innerWidth <= 991) {
                e.preventDefault();
                e.stopPropagation();

                // Prevent re-entrant/competing toggles for a short time
                if (window.__wfMenuToggleLocked) {
                    return;
                }
                window.__wfMenuToggleLocked = true;
                setTimeout(function() { window.__wfMenuToggleLocked = false; }, 450);

                const parent = this.closest('.menu-item-has-children');
                // only direct child submenu
                const subMenu = parent.querySelector(':scope > .sub-menu');
                const parentList = parent.parentElement; // the UL containing this level
                const isActive = parent.classList.contains('active');

                // mark briefly to help other scripts avoid closing it immediately
                try { parent.setAttribute('data-menu-toggle-recent', '1'); } catch (err) {}
                setTimeout(function() { try { parent.removeAttribute('data-menu-toggle-recent'); } catch (err) {} }, 500);

                

                if (isActive) {
                    // collapse this parent and any nested actives
                    
                    parent.classList.remove('active');
                    if (subMenu) {
                        // animate closed height
                        try {
                            subMenu.style.overflow = 'hidden';
                            subMenu.style.height = subMenu.scrollHeight + 'px';
                            subMenu.offsetHeight; // force repaint
                            subMenu.style.height = '0px';
                            setTimeout(function() {
                                subMenu.classList.remove('active');
                                subMenu.style.height = '';
                                subMenu.style.display = '';
                                subMenu.style.visibility = '';
                                subMenu.style.opacity = '';
                                subMenu.style.overflow = '';
                            }, 320);
                        } catch (err) {
                            try { subMenu.style.height = ''; } catch(e) {}
                        }
                    }

                    // close nested active items inside this parent
                    parent.querySelectorAll('.menu-item-has-children.active').forEach(function(nested) {
                        nested.classList.remove('active');
                        const nestedSub = nested.querySelector(':scope > .sub-menu');
                        if (nestedSub) {
                            nestedSub.classList.remove('active');
                            nestedSub.style.height = '';
                        }
                    });
                } else {
                    // close sibling menus at the same level first
                    if (parentList) {
                        Array.from(parentList.children).forEach(function(sibling) {
                            if (sibling === parent) return;
                            if (sibling.classList && sibling.classList.contains('menu-item-has-children') && sibling.classList.contains('active')) {
                                sibling.classList.remove('active');
                                const sibSub = sibling.querySelector(':scope > .sub-menu');
                                if (sibSub) {
                                    sibSub.style.height = sibSub.scrollHeight + 'px';
                                    sibSub.offsetHeight;
                                    sibSub.style.height = '0px';
                                    setTimeout(function() {
                                        sibSub.classList.remove('active');
                                        sibSub.style.height = '';
                                    }, 300);
                                }

                                // close nested inside sibling
                                sibling.querySelectorAll('.menu-item-has-children.active').forEach(function(nested) {
                                    nested.classList.remove('active');
                                    const nestedSub2 = nested.querySelector(':scope > .sub-menu');
                                    if (nestedSub2) {
                                        nestedSub2.classList.remove('active');
                                        nestedSub2.style.height = '';
                                    }
                                });
                            }
                        });
                    }

                    // open this parent
                    
                    parent.classList.add('active');
                    if (subMenu) {
                        try {
                            // ensure submenu is visible even if CSS hides it on mobile
                            subMenu.classList.add('active');
                            subMenu.style.display = 'block';
                            subMenu.style.visibility = 'visible';
                            subMenu.style.opacity = '1';
                            subMenu.style.overflow = 'hidden';

                            subMenu.style.height = '0px';
                            subMenu.offsetHeight; // force repaint
                            subMenu.style.height = subMenu.scrollHeight + 'px';
                            setTimeout(function() {
                                subMenu.style.height = '';
                                subMenu.style.overflow = '';
                            }, 340);
                        } catch (err) {
                            try { subMenu.style.height = ''; } catch(e) {}
                        }
                    }
                }
            }
        });
    });
    
    // Handle window resize
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            // Reset mobile menu state when resizing to desktop
            if (window.innerWidth > 991) {
                if (mainMenuContainer && mainMenuContainer.classList.contains('active')) {
                    mainMenuContainer.classList.remove('active');
                    menuToggle.classList.remove('active');
                    menuToggle.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('menu-open');
                }
                
                // Reset all submenus
                const activeSubmenus = document.querySelectorAll('.sub-menu.active');
                activeSubmenus.forEach(function(submenu) {
                    submenu.classList.remove('active');
                    submenu.style.height = '';
                });
                
                const activeMenuItems = document.querySelectorAll('.menu-item-has-children.active');
                activeMenuItems.forEach(function(item) {
                    item.classList.remove('active');
                });
            }
        }, 250);
    });
    
    // Sticky header functionality moved to header-footer-scripts.js
    // This code is commented out to avoid conflicts
    /*
    const header = document.querySelector('.site-header');
    let lastScrollTop = 0;
    
    window.addEventListener('scroll', function() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        if (scrollTop > 100) {
            header.classList.add('sticky');
            
            // Hide on scroll down, show on scroll up
            if (scrollTop > lastScrollTop) {
                header.classList.add('header-hide');
            } else {
                header.classList.remove('header-hide');
            }
        } else {
            header.classList.remove('sticky');
            header.classList.remove('header-hide');
        }
        
        lastScrollTop = scrollTop;
    });
    */
    
    // Add smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            
            // Skip if it's just "#" or empty
            if (targetId === '#' || targetId === '') {
                return;
            }
            
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                e.preventDefault();
                
                // Close mobile menu if open
                if (mainMenuContainer && mainMenuContainer.classList.contains('active')) {
                    mainMenuContainer.classList.remove('active');
                    menuToggle.classList.remove('active');
                    menuToggle.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('menu-open');
                }
                
                // Calculate header height for offset
                const headerHeight = header ? header.offsetHeight : 0;
                
                window.scrollTo({
                    top: targetElement.offsetTop - headerHeight,
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Add animation classes when elements come into view
    const animateOnScroll = function() {
        const elements = document.querySelectorAll('.animate-on-scroll');
        
        elements.forEach(function(element) {
            const elementPosition = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            
            if (elementPosition < windowHeight - 50) {
                element.classList.add('animated');
            }
        });
    };
    
    // Run once on page load
    animateOnScroll();
    
    // Run on scroll
    window.addEventListener('scroll', animateOnScroll);
    
    // Mobile menu items grouping for wishlist, compare and cart
    function groupMobileMenuItems() {
        const isDesktop = window.innerWidth >= 992;
        
        if (isDesktop) {
            // On desktop, restore original positions if they were moved
            restoreOriginalPositions();
            return;
        }
        
        // Find elements
        const primaryMenu = document.querySelector('#primary-menu');
        const wishlistItem = document.querySelector('.thwwc-menu-item:not(.thwwc-compare-menu-item)');
        const compareItem = document.querySelector('.thwwc-compare-menu-item');
        const headerCart = document.querySelector('.header-cart');
        
        if (!primaryMenu || !wishlistItem || !compareItem || !headerCart) {
            return;
        }
        
        // Check if already grouped
        let mobileActionsGroup = document.querySelector('.mobile-actions-group');
        
        if (!mobileActionsGroup) {
            // Create mobile actions group container
            mobileActionsGroup = document.createElement('li');
            mobileActionsGroup.className = 'menu-item mobile-actions-group';
            mobileActionsGroup.innerHTML = '<div class="mobile-actions-container"></div>';
            
            // Store original positions for restoration
            if (!wishlistItem.dataset.originalParent) {
                wishlistItem.dataset.originalParent = wishlistItem.parentNode.className || 'primary-menu';
                wishlistItem.dataset.originalNextSibling = wishlistItem.nextElementSibling ? wishlistItem.nextElementSibling.className : '';
            }
            if (!compareItem.dataset.originalParent) {
                compareItem.dataset.originalParent = compareItem.parentNode.className || 'primary-menu';
                compareItem.dataset.originalNextSibling = compareItem.nextElementSibling ? compareItem.nextElementSibling.className : '';
            }
            if (!headerCart.dataset.originalParent) {
                headerCart.dataset.originalParent = headerCart.parentNode.className || '';
                headerCart.dataset.originalNextSibling = headerCart.nextElementSibling ? headerCart.nextElementSibling.className : '';
            }
            
            // Add to end of primary menu
            primaryMenu.appendChild(mobileActionsGroup);
        }
        
        const actionsContainer = mobileActionsGroup.querySelector('.mobile-actions-container');
        
        // Move items to the group
        actionsContainer.appendChild(wishlistItem);
        actionsContainer.appendChild(compareItem);
        actionsContainer.appendChild(headerCart);
    }
    
    function restoreOriginalPositions() {
        const wishlistItem = document.querySelector('.thwwc-menu-item:not(.thwwc-compare-menu-item)');
        const compareItem = document.querySelector('.thwwc-compare-menu-item');
        const headerCart = document.querySelector('.header-cart');
        const mobileActionsGroup = document.querySelector('.mobile-actions-group');
        
        if (wishlistItem && wishlistItem.dataset.originalParent) {
            // Find original parent
            const originalParent = document.querySelector('#primary-menu') || document.querySelector('.main-menu');
            if (originalParent) {
                originalParent.appendChild(wishlistItem);
            }
        }
        
        if (compareItem && compareItem.dataset.originalParent) {
            const originalParent = document.querySelector('#primary-menu') || document.querySelector('.main-menu');
            if (originalParent) {
                originalParent.appendChild(compareItem);
            }
        }
        
        if (headerCart && headerCart.dataset.originalParent) {
            // Find original parent - probably main-menu-container or header area
            const originalParent = document.querySelector('.main-menu-container') || document.querySelector('.header-container');
            if (originalParent) {
                originalParent.appendChild(headerCart);
            }
        }
        
        // Remove mobile actions group
        if (mobileActionsGroup) {
            mobileActionsGroup.remove();
        }
    }
    
    // Run on page load and resize
    groupMobileMenuItems();
    
    let resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(groupMobileMenuItems, 250);
    });
});
