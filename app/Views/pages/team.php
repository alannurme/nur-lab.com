<?php
/**
 * Team page - ported 1:1 from legacy pages/team.php.
 *
 * @var array $members
 */
?>
<style>
/* Team Card Hover Effect */
.team-card-hover {
    border-radius: 24px;
    padding: 2rem;
    text-align: center;
    border: 1px solid rgba(255,255,255,0.08);
    background: linear-gradient(180deg, rgba(30, 30, 45, 0.9) 0%, rgba(20, 20, 35, 0.9) 100%);
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    position: relative;
    overflow: hidden;
    height: 100%;
}

.team-card-hover::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.team-card-hover:hover {
    transform: translateY(-15px) scale(1.02);
    border-color: rgba(102, 126, 234, 0.3);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 0 0 30px rgba(102, 126, 234, 0.1);
}

.team-card-hover:hover::before {
    opacity: 1;
}

.team-card-hover .team-content {
    position: relative;
    z-index: 1;
}

.team-card-hover .team-details {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease, opacity 0.3s ease;
    opacity: 0;
}

.team-card-hover:hover .team-details {
    max-height: 400px;
    opacity: 1;
    margin-top: 1rem;
}

.team-card-hover .team-social {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid rgba(255,255,255,0.05);
}

.team-card-hover:hover .team-social {
    border-top-color: rgba(102, 126, 234, 0.3);
}

.team-card-hover .social-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    color: #64748b;
    font-size: 1rem;
    transition: all 0.3s ease;
    margin: 0 0.25rem;
    text-decoration: none;
}

.team-card-hover .social-link:hover {
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-color: transparent;
    color: white;
    transform: translateY(-3px) scale(1.1);
    box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
}

/* Dark Theme Styles */
.page-header {
    padding: 150px 0 100px;
    background: #0a0a0f;
    color: #ffffff;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.page-header h1 {
    color: #ffffff !important;
}

.page-header p {
    color: #cbd5e1 !important;
}

.page-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 30% 50%, rgba(102, 126, 234, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 70% 50%, rgba(118, 75, 162, 0.15) 0%, transparent 50%);
    pointer-events: none;
}

body {
    background-color: #0a0a0f;
    color: #ffffff;
}

.section {
    padding: 100px 0;
    background: #0a0a0f;
    position: relative;
}

.section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(102, 126, 234, 0.5), transparent);
}

.section-title {
    text-align: center;
    margin-bottom: 4rem;
    position: relative;
}

.section-title h2 {
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: #ffffff;
    position: relative;
    display: inline-block;
}

.section-title h2::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    border-radius: 2px;
}

.section-title p {
    font-size: 1.25rem;
    color: #ffffff;
    margin-top: 1rem;
}

.team-card {
    background: linear-gradient(180deg, rgba(30, 30, 45, 0.9) 0%, rgba(20, 20, 35, 0.9) 100%);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px;
    padding: 2rem;
    text-align: center;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    height: 100%;
    position: relative;
    overflow: hidden;
}

.team-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #667eea, #764ba2);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.team-card:hover {
    transform: translateY(-15px);
    border-color: rgba(102, 126, 234, 0.3);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5), 
                0 0 30px rgba(102, 126, 234, 0.1);
}

.team-card:hover::before {
    opacity: 1;
}

.team-card-img-wrapper {
    position: relative;
    margin-bottom: 1.5rem;
    display: inline-block;
}

.team-card-img {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid transparent;
    background: linear-gradient(#0a0a0f, #0a0a0f) padding-box,
                linear-gradient(135deg, #667eea, #764ba2) border-box;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
    transition: all 0.3s ease;
}

.team-card:hover .team-card-img {
    transform: scale(1.05);
    box-shadow: 0 15px 40px rgba(102, 126, 234, 0.3);
}

.team-card-img-placeholder {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    margin: 0 auto 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: white;
    font-weight: 700;
    border: 4px solid transparent;
    background: linear-gradient(#0a0a0f, #0a0a0f) padding-box,
                linear-gradient(135deg, #667eea, #764ba2) border-box;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
}

.team-card h3 {
    color: #ffffff;
    font-size: 1.4rem;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.team-card .designation {
    color: #ffffff;
    font-weight: 600;
    margin-bottom: 0.5rem;
    font-size: 0.95rem;
    display: inline-block;
    padding: 0.3rem 1rem;
    border-radius: 20px;
}

.team-card .department {
    color: #ffffff;
    font-size: 0.85rem;
    margin-bottom: 1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.team-card .bio {
    color: #ffffff;
    font-size: 0.9rem;
    line-height: 1.7;
    margin-bottom: 1.5rem;
}

.team-card .skills {
    margin-bottom: 1.5rem;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.5rem;
}

.team-card .skill-tag {
    display: inline-block;
    background: rgba(102, 126, 234, 0.1);
    border: 1px solid rgba(102, 126, 234, 0.2);
    color: #a5b4fc;
    padding: 0.3rem 0.8rem;
    border-radius: 20px;
    font-size: 0.75rem;
    transition: all 0.3s ease;
}

.team-card:hover .skill-tag {
    background: rgba(102, 126, 234, 0.2);
    border-color: rgba(102, 126, 234, 0.4);
}

.team-card .social-links {
    display: flex;
    gap: 0.75rem;
    justify-content: center;
    padding-top: 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.team-card .social-links a {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    font-size: 1rem;
    transition: all 0.3s ease;
}

.team-card .social-links a:hover {
    background: linear-gradient(135deg, #667eea, #764ba2);
    border-color: transparent;
    color: white;
    transform: translateY(-3px) scale(1.1);
    box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
}

.team-card .contact-info {
    margin-bottom: 1rem;
}

.team-card .contact-info p {
    color: #ffffff;
    font-size: 0.85rem;
    margin: 0.4rem 0;
    transition: color 0.3s ease;
}

.team-card:hover .contact-info p {
    color: #ffffff;
}

.team-card .contact-info i {
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-right: 0.5rem;
    width: 18px;
}

.empty-state {
    text-align: center;
    padding: 4rem;
}

.empty-state i {
    font-size: 4rem;
    background: linear-gradient(135deg, #667eea, #764ba2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 1rem;
}

.empty-state h3 {
    color: #94a3b8;
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: #64748b;
}

/* CTA Section */
.cta-section {
    background: linear-gradient(135deg, #1e1e2f 0%, #0f0f1a 100%);
    position: relative;
    overflow: hidden;
}

.cta-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 50% 50%, rgba(102, 126, 234, 0.1) 0%, transparent 70%);
    pointer-events: none;
}

@media (max-width: 768px) {
    .section-title h2 {
        font-size: 2rem;
    }
    
    .team-card {
        padding: 1.5rem;
    }
    
    .team-card-img,
    .team-card-img-placeholder {
        width: 120px;
        height: 120px;
    }
}
</style>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <h1 class="fade-in" style="color: var(--white); margin-bottom: 1rem;">Our Team</h1>
        <p class="fade-in stagger-1" style="font-size: 1.25rem; color: rgba(255,255,255,0.9);">
            Meet the talented people behind our success
        </p>
    </div>
</section>

<!-- Team Section -->
<section class="section">
    <div class="container">
        <?php if (!empty($members)): ?>
            <div class="row g-4">
                <?php foreach ($members as $member): ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="team-card-hover">
                            <div class="team-content">
                                <?php if (!empty($member['photo'])): ?>
                                    <img src="<?= esc(media_url($member['photo']), 'attr') ?>" 
                                         alt="<?php echo htmlspecialchars($member['name']); ?>" 
                                         class="team-card-img"
                                         style="width: 140px; height: 140px; border-radius: 50%; object-fit: cover; margin-bottom: 1.5rem; border: 4px solid transparent; background: linear-gradient(#0a0a0f, #0a0a0f) padding-box, linear-gradient(135deg, #667eea, #764ba2) border-box; box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);">
                                <?php else: ?>
                                    <div class="team-card-img-placeholder" style="width: 140px; height: 140px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0 auto 1.5rem; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: white; font-weight: 700; border: 4px solid transparent; background: linear-gradient(#0a0a0f, #0a0a0f) padding-box, linear-gradient(135deg, #667eea, #764ba2) border-box;">
                                        <?php echo strtoupper(substr($member['name'] ?: 'T', 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                
                                <h3 style="color: #ffffff; font-size: 1.4rem; margin-bottom: 0.5rem;"><?php echo htmlspecialchars($member['name'] ?: 'Team Member'); ?></h3>
                                
                                <?php if (!empty($member['designation'])): ?>
                                    <p class="designation" style="color: #ffffff; font-weight: 600; margin-bottom: 0.5rem; font-size: 0.95rem;"><?php echo htmlspecialchars($member['designation']); ?></p>
                                <?php endif; ?>
                                
                                <?php if (!empty($member['department'])): ?>
                                    <p style="color: #64748b; font-size: 0.85rem; margin-bottom: 1rem;"><?php echo htmlspecialchars($member['department']); ?></p>
                                <?php endif; ?>
                                
                                <div class="team-details">
                                    <?php if (!empty($member['bio'])): ?>
                                        <p style="color: #ffffff; font-size: 0.9rem; line-height: 1.7; margin-bottom: 1rem;"><?php echo htmlspecialchars($member['bio']); ?></p>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($member['skills'])): ?>
                                        <div style="margin-bottom: 1rem; display: flex; flex-wrap: wrap; justify-content: center; gap: 0.5rem;">
                                            <?php 
                                            $skills = explode(',', $member['skills']);
                                            foreach ($skills as $skill): 
                                                if (trim($skill)):
                                            ?>
                                                <span style="display: inline-block; background: rgba(102, 126, 234, 0.1); border: 1px solid rgba(102, 126, 234, 0.2); color: #a5b4fc; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.75rem;"><?php echo htmlspecialchars(trim($skill)); ?></span>
                                            <?php 
                                                endif;
                                            endforeach; 
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($member['email']) || !empty($member['phone']) || !empty($member['location'])): ?>
                                        <div style="margin-bottom: 1rem; font-size: 0.85rem;">
                                            <?php if (!empty($member['email'])): ?>
                                                <p style="color: #ffffff; margin: 0.4rem 0;"><i class="fas fa-envelope" style="background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i> <?php echo htmlspecialchars($member['email']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($member['phone'])): ?>
                                                <p style="color: #ffffff; margin: 0.4rem 0;"><i class="fas fa-phone" style="background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i> <?php echo htmlspecialchars($member['phone']); ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($member['location'])): ?>
                                                <p style="color: #ffffff; margin: 0.4rem 0;"><i class="fas fa-map-marker-alt" style="background: linear-gradient(135deg, #667eea, #764ba2); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i> <?php echo htmlspecialchars($member['location']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="team-social">
                                    <?php if (!empty($member['linkedin']) || !empty($member['twitter']) || !empty($member['facebook']) || !empty($member['instagram']) || !empty($member['youtube']) || !empty($member['skype']) || !empty($member['website'])): ?>
                                        <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                            <?php if (!empty($member['linkedin'])): ?>
                                                <a href="<?php echo htmlspecialchars($member['linkedin']); ?>" target="_blank" class="social-link" title="LinkedIn">
                                                    <i class="fab fa-linkedin-in"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($member['twitter'])): ?>
                                                <a href="<?php echo htmlspecialchars($member['twitter']); ?>" target="_blank" class="social-link" title="Twitter">
                                                    <i class="fab fa-twitter"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($member['facebook'])): ?>
                                                <a href="<?php echo htmlspecialchars($member['facebook']); ?>" target="_blank" class="social-link" title="Facebook">
                                                    <i class="fab fa-facebook-f"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($member['instagram'])): ?>
                                                <a href="<?php echo htmlspecialchars($member['instagram']); ?>" target="_blank" class="social-link" title="Instagram">
                                                    <i class="fab fa-instagram"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($member['youtube'])): ?>
                                                <a href="<?php echo htmlspecialchars($member['youtube']); ?>" target="_blank" class="social-link" title="YouTube">
                                                    <i class="fab fa-youtube"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($member['skype'])): ?>
                                                <a href="skype:<?php echo htmlspecialchars($member['skype']); ?>" class="social-link" title="Skype">
                                                    <i class="fab fa-skype"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($member['website'])): ?>
                                                <a href="<?php echo htmlspecialchars($member['website']); ?>" target="_blank" class="social-link" title="Website">
                                                    <i class="fas fa-globe"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No Team Members Yet</h3>
                <p>Our team members will be displayed here soon.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Call to Action -->
<section class="cta-section" style="padding: 80px 0; background: #0a0a0f;">
    <div class="container text-center">
        <h2 style="color: #ffffff; margin-bottom: 1rem; font-size: 2.5rem; font-weight: 700;">Want to Work With Us?</h2>
        <p style="color: #ffffff; margin-bottom: 2rem; font-size: 1.125rem;">
            We'd love to hear from you. Let's create something amazing together.
        </p>
        <a href="<?= site_url('pages/contact') ?>" class="btn btn-primary" style="padding: 1rem 2.5rem; border-radius: 50px; font-weight: 600;">
            Get in Touch <i class="fas fa-arrow-right ms-2"></i>
        </a>
    </div>
</section>
