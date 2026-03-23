/**
 * Math Test Theme – main.js
 *
 * Lightweight vanilla JS. No framework dependencies.
 * Handles: mobile nav toggle, smooth scroll, active nav, buy-box sticky.
 *
 * @package Math_Test_Theme
 */

( function () {
    'use strict';

    // ── 1. Mobile nav toggle ────────────────────────────────────────────────

    const navToggle = document.querySelector( '.nav-toggle' );
    const primaryNav = document.querySelector( '.primary-nav' );

    if ( navToggle && primaryNav ) {
        navToggle.addEventListener( 'click', function () {
            const isOpen = primaryNav.classList.toggle( 'is-open' );
            navToggle.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
            document.body.classList.toggle( 'nav-open', isOpen );
        } );

        // Close nav when clicking outside.
        document.addEventListener( 'click', function ( e ) {
            if (
                primaryNav.classList.contains( 'is-open' ) &&
                ! primaryNav.contains( e.target ) &&
                ! navToggle.contains( e.target )
            ) {
                primaryNav.classList.remove( 'is-open' );
                navToggle.setAttribute( 'aria-expanded', 'false' );
                document.body.classList.remove( 'nav-open' );
            }
        } );

        // Close nav on Escape.
        document.addEventListener( 'keydown', function ( e ) {
            if ( e.key === 'Escape' && primaryNav.classList.contains( 'is-open' ) ) {
                primaryNav.classList.remove( 'is-open' );
                navToggle.setAttribute( 'aria-expanded', 'false' );
                navToggle.focus();
            }
        } );

        // Close nav when a link is clicked (mobile UX).
        primaryNav.querySelectorAll( 'a' ).forEach( function ( link ) {
            link.addEventListener( 'click', function () {
                if ( window.innerWidth <= 768 ) {
                    primaryNav.classList.remove( 'is-open' );
                    navToggle.setAttribute( 'aria-expanded', 'false' );
                }
            } );
        } );
    }

    // ── 2. Smooth scroll for on-page anchor links ───────────────────────────

    document.querySelectorAll( 'a[href^="#"]' ).forEach( function ( anchor ) {
        anchor.addEventListener( 'click', function ( e ) {
            const target = document.querySelector( this.getAttribute( 'href' ) );
            if ( ! target ) return;

            e.preventDefault();
            const headerOffset = parseInt(
                getComputedStyle( document.documentElement )
                    .getPropertyValue( '--header-height' ) || '64',
                10
            );
            const elementPos = target.getBoundingClientRect().top + window.scrollY;
            window.scrollTo( {
                top:      elementPos - headerOffset - 16,
                behavior: 'smooth',
            } );
            target.focus( { preventScroll: true } );
        } );
    } );

    // ── 3. Highlight active nav item based on current URL ───────────────────

    ( function setActiveNav() {
        const current = window.location.pathname;
        document.querySelectorAll( '.primary-nav__menu a' ).forEach( function ( link ) {
            try {
                const linkPath = new URL( link.href ).pathname;
                if ( linkPath === current || ( current !== '/' && current.startsWith( linkPath ) && linkPath !== '/' ) ) {
                    link.setAttribute( 'aria-current', 'page' );
                    link.parentElement.classList.add( 'current-menu-item' );
                }
            } catch ( err ) {
                // ignore malformed hrefs
            }
        } );
    } )();

    // ── 4. Buy-box intersection observer (mobile floating CTA) ─────────────

    ( function floatingBuyBtn() {
        const buyBox = document.querySelector( '.buy-box' );
        const header = document.querySelector( '.site-header' );
        if ( ! buyBox || ! header ) return;

        // Only activate on mobile where buy-box is not sticky.
        if ( window.innerWidth > 900 ) return;

        // Create a floating "Buy Now" bar that appears when the buy-box scrolls out of view.
        const floatBar = document.createElement( 'div' );
        floatBar.className = 'float-buy-bar';
        floatBar.setAttribute( 'aria-hidden', 'true' );
        floatBar.innerHTML = buyBox.querySelector( '.buy-box__cta' )
            ? buyBox.querySelector( '.buy-box__cta' ).innerHTML
            : '';
        floatBar.style.cssText = [
            'position:fixed',
            'bottom:0',
            'left:0',
            'right:0',
            'z-index:50',
            'background:#fff',
            'border-top:1px solid #e2e8f0',
            'padding:12px 16px',
            'box-shadow:0 -4px 12px rgba(0,0,0,.1)',
            'display:none',
            'transition:transform 250ms ease',
        ].join( ';' );
        document.body.appendChild( floatBar );

        const observer = new IntersectionObserver(
            function ( entries ) {
                entries.forEach( function ( entry ) {
                    floatBar.style.display = entry.isIntersecting ? 'none' : 'block';
                    floatBar.removeAttribute( 'aria-hidden' );
                } );
            },
            { rootMargin: '0px 0px -100px 0px' }
        );

        observer.observe( buyBox );
    } )();

    // ── 5. Subject card hover effect — track mouse position for subtle glow ─

    document.querySelectorAll( '.subject-card, .test-card' ).forEach( function ( card ) {
        card.addEventListener( 'mousemove', function ( e ) {
            const rect  = card.getBoundingClientRect();
            const x     = ( ( e.clientX - rect.left ) / rect.width  * 100 ).toFixed( 1 );
            const y     = ( ( e.clientY - rect.top  ) / rect.height * 100 ).toFixed( 1 );
            card.style.setProperty( '--mouse-x', x + '%' );
            card.style.setProperty( '--mouse-y', y + '%' );
        } );
    } );

    // ── 6. FAQ — ensure only one item open at a time (optional UX) ──────────

    const faqList = document.querySelector( '.faq__list' );
    if ( faqList ) {
        faqList.addEventListener( 'toggle', function ( e ) {
            if ( e.target.tagName !== 'DETAILS' || ! e.target.open ) return;
            // Close siblings.
            faqList.querySelectorAll( 'details[open]' ).forEach( function ( detail ) {
                if ( detail !== e.target ) detail.removeAttribute( 'open' );
            } );
        }, true );
    }

    // ── 7. Lazy-load images (browsers without native lazy loading) ──────────

    if ( 'loading' in HTMLImageElement.prototype ) {
        // Native lazy loading supported — nothing to do.
    } else if ( 'IntersectionObserver' in window ) {
        const imgObserver = new IntersectionObserver( function ( entries, obs ) {
            entries.forEach( function ( entry ) {
                if ( ! entry.isIntersecting ) return;
                const img = entry.target;
                if ( img.dataset.src ) {
                    img.src = img.dataset.src;
                    img.removeAttribute( 'data-src' );
                }
                obs.unobserve( img );
            } );
        } );

        document.querySelectorAll( 'img[data-src]' ).forEach( function ( img ) {
            imgObserver.observe( img );
        } );
    }

} )();
