<?php
/**
 * About page - ported 1:1 from legacy pages/about.php.
 */
?>
<style>
.page-header {
    padding: 150px 0 100px;
    background: var(--gradient-dark);
    color: var(--white);
    text-align: center;
}

/* Fix text visibility on dark background */
.page-header h1,
.page-header p,
.section h2,
.section p,
.section-title h2,
.section-title p,
.grid h2,
.grid p,
.card h3,
.card p {
    color: #ffffff !important;
}

/* Subtitle text */
.section-title p,
p.subtitle-premium {
    color: #94a3b8 !important;
}

/* Card paragraphs */
.card p {
    color: #cbd5e1 !important;
}

/* Team member text */
.team-member h4 {
    color: #ffffff !important;
}

.team-member p {
    color: #cbd5e1 !important;
}

.team-member {
    text-align: center;
}

.team-member-img {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: var(--gradient-primary);
    margin: 0 auto 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: var(--white);
    box-shadow: var(--shadow-lg);
}
</style>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1 class="fade-in" style="color: var(--white); margin-bottom: 1rem;">About Us</h1>
        <p class="fade-in stagger-1" style="font-size: 1.25rem; color: rgba(255,255,255,0.9);">
            Transforming businesses through innovation and excellence
        </p>
    </div>
</section>

<!-- About Content -->
<section class="section" style="background: var(--dark);">
    <div class="container">
        <div class="grid grid-2" style="align-items: center; gap: 4rem;">
            <div class="animate-on-scroll">
                <h2 style="margin-bottom: 1.5rem;">Who We Are</h2>
                <p style="font-size: 1.125rem; color: var(--gray); margin-bottom: 1.5rem; line-height: 1.8;">
                    NUR LAB is a leading provider of innovative business solutions, specializing in web development, 
                    digital marketing, and business consulting. Founded with a vision to empower businesses through 
                    technology, we have grown into a trusted partner for companies of all sizes.
                </p>
                <p style="font-size: 1.125rem; color: var(--gray); margin-bottom: 1.5rem; line-height: 1.8;">
                    Our team of experienced professionals combines creativity with technical expertise to deliver 
                    solutions that drive real results. We believe in building long-term partnerships with our clients, 
                    understanding their unique challenges, and crafting strategies that lead to sustainable growth.
                </p>
                <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="<?= site_url('services') ?>" class="btn btn-primary">Our Services</a>
                    <a href="<?= site_url('pages/contact') ?>" class="btn btn-outline">Contact Us</a>
                </div>
            </div>
            
            <div class="animate-on-scroll stagger-1" style="position: relative;">
                <div class="card effect-3d" style="background: var(--gradient-primary); padding: 3rem; text-align: center;">
                    <div style="font-size: 4rem; font-weight: 800; color: var(--white); margin-bottom: 0.5rem;">15+</div>
                    <p style="color: rgba(255,255,255,0.95); font-size: 1.25rem; margin-bottom: 2rem;">Years of Excellence</p>
                    
                    <div style="font-size: 4rem; font-weight: 800; color: var(--white); margin-bottom: 0.5rem;">500+</div>
                    <p style="color: rgba(255,255,255,0.95); font-size: 1.25rem; margin-bottom: 2rem;">Projects Delivered</p>
                    
                    <div style="font-size: 4rem; font-weight: 800; color: var(--white); margin-bottom: 0.5rem;">250+</div>
                    <p style="color: rgba(255,255,255,0.95); font-size: 1.25rem;">Happy Clients</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision -->
<section class="section" style="background: var(--dark);">
    <div class="container">
        <div class="grid grid-2">
            <div class="card animate-on-scroll hover-lift" style="background: var(--gradient-primary); color: var(--white);">
                <i class="fas fa-bullseye" style="font-size: 3rem; margin-bottom: 1.5rem;"></i>
                <h3 style="color: var(--white); margin-bottom: 1rem;">Our Mission</h3>
                <p style="color: rgba(255,255,255,0.95); font-size: 1.125rem; line-height: 1.8;">
                    To empower businesses with innovative technology solutions that drive growth, enhance efficiency, 
                    and create lasting value. We strive to be the catalyst for our clients' digital transformation journey.
                </p>
            </div>
            
            <div class="card animate-on-scroll hover-lift stagger-1" style="background: var(--gradient-secondary); color: var(--white);">
                <i class="fas fa-eye" style="font-size: 3rem; margin-bottom: 1.5rem;"></i>
                <h3 style="color: var(--white); margin-bottom: 1rem;">Our Vision</h3>
                <p style="color: rgba(255,255,255,0.95); font-size: 1.125rem; line-height: 1.8;">
                    To be the world's most trusted technology partner, recognized for delivering exceptional solutions, 
                    fostering innovation, and creating positive impact for businesses and communities worldwide.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Core Values -->
<section class="section" style="background: var(--dark);">
    <div class="container">
        <div class="section-title">
            <h2>Our Core Values</h2>
            <p>The principles that guide everything we do</p>
        </div>
        
        <div class="grid grid-3">
            <div class="card animate-on-scroll text-center hover-lift" style="background: rgba(30,30,40,0.8);">
                <i class="fas fa-lightbulb" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem;">Innovation</h3>
                <p style="color: var(--gray);">
                    We constantly push boundaries and explore new technologies to deliver cutting-edge solutions
                </p>
            </div>
            
            <div class="card animate-on-scroll text-center hover-lift stagger-1">
                <i class="fas fa-handshake" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem;">Integrity</h3>
                <p style="color: var(--gray);">
                    We build trust through transparency, honesty, and ethical business practices in all our dealings
                </p>
            </div>
            
            <div class="card animate-on-scroll text-center hover-lift stagger-2">
                <i class="fas fa-users" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem;">Collaboration</h3>
                <p style="color: var(--gray);">
                    We believe in teamwork and partnership, working closely with clients to achieve shared success
                </p>
            </div>
            
            <div class="card animate-on-scroll text-center hover-lift stagger-3">
                <i class="fas fa-award" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem;">Excellence</h3>
                <p style="color: var(--gray);">
                    We maintain the highest standards of quality in every project, never settling for mediocrity
                </p>
            </div>
            
            <div class="card animate-on-scroll text-center hover-lift stagger-4">
                <i class="fas fa-heart" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem;">Customer Focus</h3>
                <p style="color: var(--gray);">
                    Our clients' success is our success; we go above and beyond to exceed expectations
                </p>
            </div>
            
            <div class="card animate-on-scroll text-center hover-lift stagger-5">
                <i class="fas fa-rocket" style="font-size: 3rem; color: var(--primary); margin-bottom: 1rem;"></i>
                <h3 style="margin-bottom: 1rem;">Agility</h3>
                <p style="color: var(--gray);">
                    We adapt quickly to changing needs and market dynamics to deliver timely solutions
                </p>
            </div>
        </div>
    </div>
</section>
