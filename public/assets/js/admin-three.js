// Admin 3D Background
class Admin3DScene {
    constructor(canvasId) {
        this.canvas = document.getElementById(canvasId);
        if (!this.canvas) return;

        this.init();
        this.createObjects();
        this.animate();
        this.handleResize();
    }

    init() {
        this.scene = new THREE.Scene();

        this.camera = new THREE.PerspectiveCamera(
            75,
            window.innerWidth / window.innerHeight,
            0.1,
            1000
        );
        this.camera.position.z = 8;

        this.renderer = new THREE.WebGLRenderer({
            canvas: this.canvas,
            alpha: true,
            antialias: false // Optimization: Disable antialiasing for background
        });
        this.renderer.setSize(window.innerWidth, window.innerHeight);
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5)); // Optimization: Cap pixel ratio lower

        // Red lighting for dark theme
        const ambientLight = new THREE.AmbientLight(0xffffff, 0.3);
        this.scene.add(ambientLight);

        const pointLight = new THREE.PointLight(0xdc2626, 1.5);
        pointLight.position.set(5, 5, 5);
        this.scene.add(pointLight);

        const pointLight2 = new THREE.PointLight(0xef4444, 1);
        pointLight2.position.set(-5, -5, 5);
        this.scene.add(pointLight2);
    }

    createObjects() {
        this.objects = [];

        // Create geometric shapes with red theme
        const geometries = [
            new THREE.IcosahedronGeometry(1.5, 0),
            new THREE.OctahedronGeometry(1.5),
            new THREE.TorusKnotGeometry(1, 0.3, 100, 16),
        ];

        const materials = [
            new THREE.MeshPhongMaterial({
                color: 0xdc2626,
                wireframe: true,
                transparent: true,
                opacity: 0.6
            }),
            new THREE.MeshPhongMaterial({
                color: 0xef4444,
                wireframe: true,
                transparent: true,
                opacity: 0.5
            }),
            new THREE.MeshPhongMaterial({
                color: 0xb91c1c,
                wireframe: true,
                transparent: true,
                opacity: 0.4
            })
        ];

        geometries.forEach((geometry, index) => {
            const mesh = new THREE.Mesh(geometry, materials[index]);
            mesh.position.x = (index - 1) * 4;
            mesh.position.y = Math.sin(index) * 2;
            mesh.position.z = -3;

            this.objects.push(mesh);
            this.scene.add(mesh);
        });

        // Particle system (Optimization: Reduce count from 800 to 300)
        const particlesGeometry = new THREE.BufferGeometry();
        const particlesCount = 300;
        const posArray = new Float32Array(particlesCount * 3);

        for (let i = 0; i < particlesCount * 3; i++) {
            posArray[i] = (Math.random() - 0.5) * 30; // Spread them out more
        }

        particlesGeometry.setAttribute(
            'position',
            new THREE.BufferAttribute(posArray, 3)
        );

        const particlesMaterial = new THREE.PointsMaterial({
            size: 0.04,
            color: 0xdc2626,
            transparent: true,
            opacity: 0.5,
            blending: THREE.AdditiveBlending
        });

        this.particlesMesh = new THREE.Points(particlesGeometry, particlesMaterial);
        this.scene.add(this.particlesMesh);
    }

    animate = () => {
        requestAnimationFrame(this.animate);

        this.objects.forEach((obj, index) => {
            obj.rotation.x += 0.002 + (index * 0.001);
            obj.rotation.y += 0.003 + (index * 0.001);
            obj.position.y += Math.sin(Date.now() * 0.001 + index) * 0.002;
        });

        if (this.particlesMesh) {
            this.particlesMesh.rotation.y += 0.0008;
            this.particlesMesh.rotation.x += 0.0003;
        }

        this.renderer.render(this.scene, this.camera);
    }

    handleResize() {
        window.addEventListener('resize', () => {
            this.camera.aspect = window.innerWidth / window.innerHeight;
            this.camera.updateProjectionMatrix();
            this.renderer.setSize(window.innerWidth, window.innerHeight);
        });
    }
}

// Initialize on DOM load
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('login-3d-canvas')) {
        new Admin3DScene('login-3d-canvas');
    }
    if (document.getElementById('admin-3d-canvas')) {
        new Admin3DScene('admin-3d-canvas');
    }
});
