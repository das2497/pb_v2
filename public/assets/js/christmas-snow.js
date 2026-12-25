// Falling snow for the Christmas theme (see partials/christmas-theme.blade.php).
// One canvas that never takes clicks. The flakes are white, so they show on the
// page background but disappear over white cards and tables.
(function () {
    // Chat and full-screen reports get fewer, fainter flakes.
    var calm = ['calm', 'snow'].indexOf(document.documentElement.dataset.xmas) !== -1;
    var canvas = document.createElement('canvas');
    var ctx = canvas.getContext('2d');
    var flakes = [];
    var width = 0;
    var height = 0;
    var last = 0;

    canvas.className = 'xmas-snow';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.appendChild(canvas);

    function makeFlake() {
        var depth = Math.random(); // 0 = far away, 1 = close
        return {
            x: Math.random() * width,
            y: Math.random() * height,
            r: 1.2 + depth * 3,
            speed: 22 + depth * 48, // px per second
            sway: 8 + Math.random() * 18,
            phase: Math.random() * Math.PI * 2,
            alpha: (0.5 + depth * 0.45) * (calm ? 0.5 : 1),
            crystal: depth > 0.72
        };
    }

    function resize() {
        var ratio = Math.min(window.devicePixelRatio || 1, 2);
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

        var count = Math.min(130, Math.round(width * height / 9000));
        if (calm) count = Math.round(count / 3);
        flakes.length = Math.min(flakes.length, count);
        while (flakes.length < count) flakes.push(makeFlake());
        draw();
    }

    function draw() {
        ctx.clearRect(0, 0, width, height);
        ctx.fillStyle = ctx.strokeStyle = '#fff';
        ctx.lineWidth = 1.3;
        flakes.forEach(function (f) {
            var x = f.x + Math.sin(f.phase) * f.sway;
            ctx.globalAlpha = f.alpha;
            ctx.beginPath();
            if (f.crystal) {
                var size = f.r * 1.9;
                for (var i = 0; i < 3; i++) {
                    var a = f.phase * 0.5 + i * Math.PI / 3;
                    ctx.moveTo(x - Math.cos(a) * size, f.y - Math.sin(a) * size);
                    ctx.lineTo(x + Math.cos(a) * size, f.y + Math.sin(a) * size);
                }
                ctx.stroke();
            } else {
                ctx.arc(x, f.y, f.r, 0, Math.PI * 2);
                ctx.fill();
            }
        });
    }

    function tick(now) {
        // Capped so flakes do not jump after the tab was in the background.
        var dt = Math.min((now - last) / 1000, 0.05);
        last = now;
        flakes.forEach(function (f) {
            f.y += f.speed * dt;
            f.phase += dt * 0.8;
            if (f.y > height + 10) {
                f.y = -10;
                f.x = Math.random() * width;
            }
        });
        draw();
        requestAnimationFrame(tick);
    }

    window.addEventListener('resize', resize);
    resize();

    // Falls even when the computer has animations switched off (common on office
    // PCs): the snow is the point of the theme, and CHRISTMAS_THEME turns it off.
    last = performance.now();
    requestAnimationFrame(tick);
})();
