<?php
/**
 * Pricing page - ported 1:1 from legacy pages/pricing.php.
 *
 * @var array $services
 */
?>
<style>
.page-header {
    padding: 150px 0 100px;
    background: var(--gradient-dark);
    color: var(--white);
    text-align: center;
}

.pricing-card {
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.pricing-card.featured {
    border: 3px solid var(--primary);
    transform: scale(1.05);
}

.featured-badge {
    position: absolute;
    top: -15px;
    left: 50%;
    transform: translateX(-50%);
    background: var(--gradient-primary);
    color: var(--white);
    padding: 0.5rem 1.5rem;
    border-radius: var(--radius-full);
    font-weight: 700;
    font-size: 0.875rem;
    box-shadow: var(--shadow-lg);
}
</style>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1 class="fade-in" style="color: var(--white); margin-bottom: 1rem;">Pricing Plans</h1>
        <p class="fade-in stagger-1" style="font-size: 1.25rem; color: rgba(255,255,255,0.9);">
            Choose the perfect plan for your business needs
        </p>
    </div>
</section>

<!-- Pricing Section -->
<section class="section">
    <div class="container">
        <div class="grid grid-2">
            <?php foreach ($services as $index => $service): 
                $features = json_decode($service['features'], true);
                $is_featured = $index === 1; // Make second service featured
            ?>
            <div class="card effect-3d hover-lift animate-on-scroll stagger-<?php echo ($index % 6) + 1; ?> pricing-card <?php echo $is_featured ? 'featured' : ''; ?>">
                <?php if ($is_featured): ?>
                <div class="featured-badge">
                    <i class="fas fa-star"></i> MOST POPULAR
                </div>
                <?php endif; ?>
                
                <div style="text-align: center; padding: 2rem 0; border-bottom: 2px solid var(--light);">
                    <div style="width: 80px; height: 80px; background: var(--gradient-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <i class="fas <?php echo htmlspecialchars($service['icon']); ?>" style="font-size: 2rem; color: var(--white);"></i>
                    </div>
                    <h3 style="margin-bottom: 0.5rem; color: var(--dark);">
                        <?php echo htmlspecialchars($service['title']); ?>
                    </h3>
                    <p style="color: var(--gray); margin-bottom: 1.5rem;">
                        <?php echo htmlspecialchars($service['description']); ?>
                    </p>
                    <div style="display: flex; align-items: baseline; justify-content: center; margin-bottom: 0.5rem;">
                        <span style="font-size: 3.5rem; font-weight: 800; color: var(--primary);">
                            ৳<?php echo number_format($service['price'], 0); ?>
                        </span>
                        <span style="font-size: 1.125rem; color: var(--gray); margin-left: 0.5rem;">/project</span>
                    </div>
                    <p style="color: var(--gray); font-size: 0.95rem;">One-time payment</p>
                </div>
                
                <div style="padding: 2rem 0; flex-grow: 1;">
                    <?php if ($features): ?>
                    <ul style="list-style: none;">
                        <?php foreach ($features as $feature): ?>
                        <li style="padding: 0.75rem 0; color: var(--gray); display: flex; align-items: flex-start; gap: 0.75rem;">
                            <i class="fas fa-check-circle" style="color: var(--accent); flex-shrink: 0; margin-top: 0.25rem;"></i>
                            <span><?php echo htmlspecialchars($feature); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
                
                <div style="padding: 2rem 0; border-top: 2px solid var(--light);">
                    <a href="<?= site_url('pages/contact') ?>" 
                       class="btn <?php echo $is_featured ? 'btn-primary' : 'btn-outline'; ?> select-service" 
                       data-service-id="<?php echo $service['id']; ?>" 
                       data-service-name="<?php echo htmlspecialchars($service['title']); ?>"
                       style="width: 100%; font-size: 1.125rem;">
                        Get Started
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Custom Solutions -->
<section class="section" style="background: var(--light);">
    <div class="container">
        <div class="card animate-on-scroll" style="background: var(--gradient-accent); padding: 4rem 2rem; text-align: center; max-width: 800px; margin: 0 auto;">
            <h2 style="color: var(--white); margin-bottom: 1.5rem;">Need a Custom Solution?</h2>
            <p style="color: rgba(255,255,255,0.95); font-size: 1.125rem; margin-bottom: 2.5rem; line-height: 1.8;">
                Our pricing is flexible and tailored to your specific needs. Contact us for a personalized quote 
                that fits your budget and requirements perfectly.
            </p>
            <a href="<?= site_url('pages/contact') ?>" class="btn" style="background: var(--white); color: var(--accent-dark); font-size: 1.125rem;">
                <i class="fas fa-envelope"></i> Request Custom Quote
            </a>
        </div>
    </div>
</section>

<!-- FAQ Section -->
<section class="section">
    <div class="container">
        <div class="section-title">
            <h2>Frequently Asked Questions</h2>
            <p>Everything you need to know about our pricing</p>
        </div>
        
        <div style="max-width: 800px; margin: 0 auto;">
            <div class="card animate-on-scroll" style="margin-bottom: 1.5rem;">
                <h4 style="color: var(--dark); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                    <i class="fas fa-question-circle" style="color: var(--primary);"></i>
                    What's included in the pricing?
                </h4>
                <p style="color: var(--gray);">
                    All our packages include the complete development, deployment, and initial support. Specific features 
                    vary by package and are listed in each plan.
                </p>
            </div>
            
            <div class="card animate-on-scroll stagger-1" style="margin-bottom: 1.5rem;">
                <h4 style="color: var(--dark); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                    <i class="fas fa-question-circle" style="color: var(--primary);"></i>
                    Do you offer payment plans?
                </h4>
                <p style="color: var(--gray);">
                    Yes! We offer flexible payment plans for larger projects. Contact us to discuss installment options 
                    that work for your budget.
                </p>
            </div>
            
            <div class="card animate-on-scroll stagger-2" style="margin-bottom: 1.5rem;">
                <h4 style="color: var(--dark); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                    <i class="fas fa-question-circle" style="color: var(--primary);"></i>
                    What if I need additional features?
                </h4>
                <p style="color: var(--gray);">
                    We can customize any package to include additional features. Simply reach out to us with your requirements 
                    and we'll provide a custom quote.
                </p>
            </div>
            
            <div class="card animate-on-scroll stagger-3">
                <h4 style="color: var(--dark); margin-bottom: 1rem; display: flex; align-items: center; gap: 0.75rem;">
                    <i class="fas fa-question-circle" style="color: var(--primary);"></i>
                    Is there ongoing support?
                </h4>
                <p style="color: var(--gray);">
                    Yes, all packages include initial support. We also offer maintenance and support packages for long-term 
                    assistance and updates.
                </p>
            </div>
        </div>
    </div>
</section>
