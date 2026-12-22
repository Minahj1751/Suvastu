// Homepage scroll-driven 3D building construction (Three.js + GSAP ScrollTrigger).
// Progressive enhancement: if WebGL/GSAP/Three.js are unavailable, a static
// fallback image/section remains and the page stays fully usable.
(function () {
    'use strict';

    var canvas = document.getElementById('buildingCanvas');
    var section = document.getElementById('constructionSection');
    if (!canvas || !section) return;

    // Respect reduced-motion: skip the animation entirely
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        section.style.display = 'none';
        return;
    }

    var libsReady = false;
    function init() {
        if (libsReady) return;
        libsReady = true;
        try {
            buildScene();
        } catch (err) {
            console.warn('Building animation unavailable:', err);
            section.style.display = 'none';
        }
    }

    // Load vendor scripts dynamically; if any fail, hide the section.
    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            var s = document.createElement('script');
            s.src = src;
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    var vendorBase = (function () {
        if (window.SUVASTU && window.SUVASTU.path) {
            return window.SUVASTU.path + 'assets/vendor/';
        }
        var scriptEl = document.currentScript || document.querySelector('script[src*="assets/js/building.js"]');
        if (scriptEl && scriptEl.src) {
            try {
                var p = new URL(scriptEl.src, location.href).pathname.replace(/\/assets\/js\/building\.js.*$/, '/');
                return (p || '/') + 'assets/vendor/';
            } catch (e) { /* fall through */ }
        }
        var m = location.pathname.match(/^(.*)\/assets\//);
        return (m ? m[1] : '') + '/assets/vendor/';
    })();

    loadScript(vendorBase + 'three.min.js')
        .then(function () { return loadScript(vendorBase + 'gsap.min.js'); })
        .then(function () { return loadScript(vendorBase + 'ScrollTrigger.min.js'); })
        .then(init)
        .catch(function () { section.style.display = 'none'; });

    function buildScene() {
        if (typeof THREE === 'undefined' || typeof gsap === 'undefined') {
            throw new Error('Libraries missing');
        }

        var renderer;
        try {
            renderer = new THREE.WebGLRenderer({ canvas: canvas, antialias: true, alpha: false });
        } catch (e) {
            throw new Error('WebGL unavailable');
        }
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));

        var scene = new THREE.Scene();
        scene.background = new THREE.Color(0x1b2b4d);
        scene.fog = new THREE.Fog(0x1b2b4d, 30, 90);

        var camera = new THREE.PerspectiveCamera(50, 1, 0.1, 200);
        camera.position.set(16, 12, 22);
        camera.lookAt(0, 5, 0);

        // Lights
        scene.add(new THREE.AmbientLight(0xffffff, 0.55));
        var sun = new THREE.DirectionalLight(0xfff2d0, 0.9);
        sun.position.set(10, 20, 10);
        scene.add(sun);

        var ground = new THREE.Mesh(
            new THREE.PlaneGeometry(60, 60),
            new THREE.MeshStandardMaterial({ color: 0x22304f, roughness: 1 })
        );
        ground.rotation.x = -Math.PI / 2;
        scene.add(ground);

        // ---- Building parts, grouped by construction stage ----
        var materials = {
            concrete: new THREE.MeshStandardMaterial({ color: 0x9aa3b2, roughness: .9 }),
            frame: new THREE.MeshStandardMaterial({ color: 0xc9a227, roughness: .6, metalness: .3 }),
            wall: new THREE.MeshStandardMaterial({ color: 0xe8e4da, roughness: .85 }),
            glass: new THREE.MeshStandardMaterial({ color: 0x7fb3d5, roughness: .2, metalness: .4, transparent: true, opacity: .85 }),
            accent: new THREE.MeshStandardMaterial({ color: 0x33479b, roughness: .7 })
        };

        function box(w, h, d, mat, x, y, z) {
            var m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
            m.position.set(x, y + h / 2, z);
            m.castShadow = true;
            return m;
        }

        var group = new THREE.Group();
        scene.add(group);

        // Stage 0 — foundation & site base
        var foundation = new THREE.Group();
        foundation.add(box(12, 0.6, 10, materials.concrete, 0, 0, 0));
        foundation.add(box(10, 0.4, 8, materials.concrete, 0, 0.6, 0));
        // crane silhouette
        var craneMat = new THREE.MeshStandardMaterial({ color: 0xc9a227 });
        var crane = new THREE.Group();
        crane.add(box(0.4, 8, 0.4, craneMat, -8, 0, -6));
        crane.add(box(6, 0.4, 0.4, craneMat, -5.4, 7.8, -6));
        var cable = box(0.08, 3, 0.08, craneMat, -3, 4.8, -6);
        crane.add(cable);
        foundation.add(crane);
        group.add(foundation);

        // Stage 1 — structural frame (columns + slabs)
        var frame = new THREE.Group();
        var floors = 5;
        for (var f = 0; f < floors; f++) {
            var y = 1 + f * 2.6;
            // corner + mid columns
            [[-4.5,-3.5],[4.5,-3.5],[-4.5,3.5],[4.5,3.5],[-1.5,0],[1.5,0]].forEach(function (c) {
                frame.add(box(0.35, 2.6, 0.35, materials.frame, c[0], y, c[1]));
            });
            // slab
            frame.add(box(10, 0.25, 8, materials.concrete, 0, y + 2.6, 0));
        }
        group.add(frame);

        // Stage 2 — walls & glass facade
        var walls = new THREE.Group();
        for (var w = 0; w < floors; w++) {
            var wy = 1.25 + w * 2.6;
            walls.add(box(9.6, 2.3, 0.2, materials.wall, 0, wy, -3.4));   // back
            walls.add(box(9.6, 2.3, 0.2, materials.wall, 0, wy, 3.4));    // front
            walls.add(box(0.2, 2.3, 6.8, materials.glass, -4.4, wy, 0));   // left glass
            walls.add(box(0.2, 2.3, 6.8, materials.glass, 4.4, wy, 0));    // right glass
        }
        // roof + accent band
        walls.add(box(10, 0.3, 8, materials.accent, 0, 1 + floors * 2.6, 0));
        group.add(walls);

        // Stage 3 — finishing details (entrance, balconies, signage)
        var finish = new THREE.Group();
        finish.add(box(2.4, 2.6, 0.4, materials.accent, 0, 1, 4.2));      // entrance
        finish.add(box(2.8, 0.25, 1.4, materials.frame, 0, 3.6, 4.2));   // canopy
        for (var b = 0; b < 3; b++) {
            finish.add(box(2.2, 0.18, 1.0, materials.concrete, -3, 1.4 + b * 2.6, 4.3));
            finish.add(box(2.2, 0.18, 1.0, materials.concrete, 3, 1.4 + b * 2.6, 4.3));
        }
        var sign = box(4, 0.8, 0.2, materials.frame, 0, 1 + floors * 2.6 + 1.2, 0);
        finish.add(sign);
        group.add(finish);

        // Start hidden per stage
        foundation.visible = true; frame.visible = false; walls.visible = false; finish.visible = false;

        // Resize
        function resize() {
            var w = canvas.clientWidth, h = canvas.clientHeight;
            if (canvas.width !== w || canvas.height !== h) {
                renderer.setSize(w, h, false);
                camera.aspect = w / h;
                camera.updateProjectionMatrix();
            }
        }
        window.addEventListener('resize', resize);
        resize();

        // Scroll-driven progress via GSAP ScrollTrigger
        var progress = { v: 0 };
        var stages = [foundation, frame, walls, finish];
        var labels = document.querySelectorAll('.construction-labels .stage');
        var bar = document.getElementById('buildProgress');

        gsap.to(progress, {
            v: 1,
            ease: 'none',
            scrollTrigger: {
                trigger: '.construction-scroll-space',
                start: 'top top',
                end: 'bottom bottom',
                scrub: 0.5,
                onUpdate: function () {
                    var v = progress.v;
                    // stage thresholds
                    var activeStage = v < 0.25 ? 0 : v < 0.5 ? 1 : v < 0.78 ? 2 : 3;
                    stages.forEach(function (g, i) {
                        g.visible = i <= activeStage;
                    });
                    labels.forEach(function (l, i) {
                        l.classList.toggle('active', i === activeStage);
                    });
                    if (bar) bar.style.width = (v * 100).toFixed(1) + '%';
                }
            }
        });

        // Gentle idle rotation + render loop
        var clock = new THREE.Clock();
        (function animate() {
            requestAnimationFrame(animate);
            var t = clock.getElapsedTime();
            group.rotation.y = Math.sin(t * 0.15) * 0.15;
            camera.position.y = 12 + Math.sin(t * 0.3) * 0.6;
            camera.lookAt(0, 5, 0);
            resize();
            renderer.render(scene, camera);
        })();
    }
})();
