// Advanced Three.js Setup - Desktop Only, Lazy Loaded
document.addEventListener('DOMContentLoaded', () => {
    // Skip on mobile or low-power devices
    const isMobile = window.innerWidth < 768 || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
    if (isMobile) return;
    
    // Check if Three.js is loaded
    if (typeof THREE === 'undefined') return;
    
    const canvas = document.querySelector('#3d-bg');
    if (!canvas) return;

    try {
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(75, window.innerWidth / window.innerHeight, 0.1, 1000);
        const renderer = new THREE.WebGLRenderer({
            canvas: canvas,
            alpha: true,
            antialias: false,
            powerPreference: 'low-power'
        });

        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1));

        const colors = [0xdc2626, 0x1a1a1a, 0x050505];

        const ambientLight = new THREE.AmbientLight(0xffffff, 0.4);
        scene.add(ambientLight);

        const pointLight = new THREE.PointLight(0xdc2626, 1);
        pointLight.position.set(5, 5, 5);
        scene.add(pointLight);

        // Reduced particle count
        const particlesGeometry = new THREE.BufferGeometry();
        const count = 300;
        const positions = new Float32Array(count * 3);

        for (let i = 0; i < count * 3; i++) {
            positions[i] = (Math.random() - 0.5) * 15;
        }

        particlesGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));

        const particlesMaterial = new THREE.PointsMaterial({
            size: 0.015,
            sizeAttenuation: true,
            color: 0xdc2626,
            transparent: true,
            opacity: 0.4
        });

        const particles = new THREE.Points(particlesGeometry, particlesMaterial);
        scene.add(particles);

        // Fewer cubes
        const cubes = [];
        const cubeCount = 6;

        for (let i = 0; i < cubeCount; i++) {
            const geometry = new THREE.BoxGeometry(0.15, 0.15, 0.15);
            const material = new THREE.MeshPhongMaterial({
                color: colors[Math.floor(Math.random() * colors.length)],
                transparent: true,
                opacity: 0.5
            });
            const cube = new THREE.Mesh(geometry, material);

            cube.position.set(
                (Math.random() - 0.5) * 8,
                (Math.random() - 0.5) * 8,
                (Math.random() - 0.5) * 8
            );

            cube.rotation.set(Math.random() * Math.PI, Math.random() * Math.PI, 0);
            const scale = Math.random() * 2 + 0.5;
            cube.scale.set(scale, scale, scale);

            scene.add(cube);
            cubes.push(cube);
        }

        camera.position.z = 4;

        let mouseX = 0;
        let mouseY = 0;

        document.addEventListener('mousemove', (event) => {
            mouseX = (event.clientX / window.innerWidth - 0.5) * 0.2;
            mouseY = (event.clientY / window.innerHeight - 0.5) * 0.2;
        });

        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1));
        });

        const clock = new THREE.Clock();
        let animating = true;

        function animate() {
            if (!animating) return;
            
            const elapsedTime = clock.getElapsedTime();

            cubes.forEach((cube, index) => {
                cube.rotation.x += 0.002 * (index % 3 + 1);
                cube.rotation.y += 0.002 * (index % 2 + 1);
            });

            particles.rotation.y = elapsedTime * 0.02;

            camera.position.x += (mouseX - camera.position.x) * 0.02;
            camera.position.y += (-mouseY - camera.position.y) * 0.02;
            camera.lookAt(scene.position);

            renderer.render(scene, camera);
            requestAnimationFrame(animate);
        }

        // Start animation
        animate();
        
        // Pause when tab is not visible
        document.addEventListener('visibilitychange', () => {
            animating = !document.hidden;
        });
        
    } catch (e) {
        console.warn('3D background failed:', e);
    }
});
