<?php
$current_page = 'about';
$page_title   = 'About Us – Enterprise Engineering & Industrial Supply';
$page_desc    = 'Learn about Merchant Brothers, a leading distributor of industrial automation, electrical, and pneumatic machinery components with 20+ years of engineering excellence.';
$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'About Us', 'url' => '/about.php']
];
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

    <!-- ═══════════════════════════════════════════════
         PAGE HERO
         ═══════════════════════════════════════════════ -->
    <section class="min-h-[450px] relative flex items-center justify-center overflow-hidden bg-brand-dark pt-28 pb-16">
        <img class="absolute inset-0 w-full h-full object-cover opacity-30"
             src="https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&q=80"
             alt="Industrial architecture backdrop">
        <div class="absolute inset-0 bg-gradient-to-b from-brand-dark/90 via-brand-dark/95 to-brand-dark"></div>
        
        <div class="relative z-10 text-center text-white px-6 max-w-4xl mx-auto reveal-fade-up">
            <span class="inline-block px-4 py-1.5 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-4 border border-white/10 backdrop-blur-md">
                Established Legacy
            </span>
            <h1 class="text-4xl sm:text-6xl font-heading font-extrabold mb-6 leading-tight">
                Engineering Trust Through <br class="hidden sm:inline">
                <span class="text-brand-yellow">Industrial Leadership</span>
            </h1>
            <p class="text-lg sm:text-xl text-brand-light/90 max-w-2xl mx-auto font-subheading font-medium leading-relaxed">
                Providing industrial machinery solutions and OEM component distribution through two generations of engineering expertise.
            </p>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         OUR STORY
         ═══════════════════════════════════════════════ -->
    <section class="py-24 bg-white">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">

                <div class="reveal-fade-up">
                    <span class="inline-block px-3 py-1 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-4">
                        Our Genesis
                    </span>
                    <h2 class="text-3xl sm:text-4xl lg:text-5xl font-heading font-bold mb-6 text-brand-dark leading-tight">
                        How Merchant Brothers Transformed Industrial Supply
                    </h2>
                    <p class="text-gray-600 mb-6 leading-relaxed font-body text-base">
                        What started as a specialized family-run engineering venture has transformed into a leading global supplier of automation, electrical, and pneumatic machinery parts. Founded by the Nayi &amp; Merchant family, our company was built on a single core promise: to supply components that never fail and service that always delivers.
                    </p>
                    <p class="text-gray-600 mb-8 leading-relaxed font-body text-base">
                        With over two decades in the industry, we have witnessed the rapid evolution of modern manufacturing. From traditional mechanical systems to modern smart factory automation, we stay at the forefront to ensure our industrial clients access reliable, precision-tested hardware.
                    </p>

                    <?php if (doc_exists('company-profile-domestic.pdf')): ?>
                    <div class="mb-8">
                        <a href="/merchant-brothers/assets/docs/company-profile-domestic.pdf"
                           download="Merchant-Brothers-Company-Profile.pdf"
                           target="_blank"
                           class="btn-primary inline-flex items-center gap-2.5 bg-brand-dark text-white px-6 py-3.5 rounded-2xl text-xs font-btn font-bold hover:bg-brand-medium transition-all shadow-md">
                            <i class="fa-solid fa-file-pdf text-brand-yellow text-sm"></i>
                            <span>Download Company Profile</span>
                        </a>
                    </div>
                    <?php elseif ($profile_url): ?>
                    <div class="mb-8">
                        <a href="<?= $profile_url ?>" download="Merchant-Brothers-Company-Profile.pdf"
                           class="btn-primary inline-flex items-center gap-2.5 bg-brand-dark text-white px-6 py-3.5 rounded-2xl text-xs font-btn font-bold hover:bg-brand-medium transition-all shadow-md">
                            <i class="fa-solid fa-file-pdf text-brand-yellow text-sm"></i>
                            <span>Download Company Profile</span>
                        </a>
                    </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-3 gap-6 pt-4 border-t border-gray-100">
                        <div class="text-center p-4 rounded-2xl bg-gray-50 border border-gray-100">
                            <h3 class="text-3xl font-heading font-bold text-brand-dark">500+</h3>
                            <p class="text-xs text-gray-500 font-subheading uppercase tracking-wider mt-1">Global Clients</p>
                        </div>
                        <div class="text-center p-4 rounded-2xl bg-gray-50 border border-gray-100">
                            <h3 class="text-3xl font-heading font-bold text-brand-dark">10k+</h3>
                            <p class="text-xs text-gray-500 font-subheading uppercase tracking-wider mt-1">Parts Delivered</p>
                        </div>
                        <div class="text-center p-4 rounded-2xl bg-gray-50 border border-gray-100">
                            <h3 class="text-3xl font-heading font-bold text-brand-dark">24h</h3>
                            <p class="text-xs text-gray-500 font-subheading uppercase tracking-wider mt-1">RFQ Response</p>
                        </div>
                    </div>
                </div>

                <div class="relative reveal-fade-up stagger-2">
                    <div class="relative rounded-3xl overflow-hidden shadow-2xl border border-gray-100 group">
                        <img class="h-[520px] w-full object-cover group-hover:scale-105 transition-transform duration-700"
                             src="https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&q=80"
                             alt="Modern industrial office with technical hardware components on clean table">
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         TIMELINE MILESTONES
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 border-y border-gray-100">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16 reveal-fade-up">
                <span class="inline-block px-3 py-1 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-4">
                    Evolution &amp; Milestones
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-bold text-brand-dark">Our Journey of Excellence</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="bg-white p-6 rounded-2xl border border-gray-200/70 shadow-sm hover:shadow-md transition-shadow">
                    <span class="text-xs font-bold text-brand-yellow bg-brand-dark px-3 py-1 rounded-full font-mono">2005</span>
                    <h4 class="text-lg font-heading font-bold mt-4 mb-2 text-brand-dark">Foundation</h4>
                    <p class="text-gray-600 text-xs leading-relaxed font-body">Established regional distribution center serving local textile and manufacturing plants.</p>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-gray-200/70 shadow-sm hover:shadow-md transition-shadow">
                    <span class="text-xs font-bold text-brand-yellow bg-brand-dark px-3 py-1 rounded-full font-mono">2012</span>
                    <h4 class="text-lg font-heading font-bold mt-4 mb-2 text-brand-dark">Automation Division</h4>
                    <p class="text-gray-600 text-xs leading-relaxed font-body">Expanded supply line to include PLCs, VFDs, sensors, and heavy industrial automation units.</p>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-gray-200/70 shadow-sm hover:shadow-md transition-shadow">
                    <span class="text-xs font-bold text-brand-yellow bg-brand-dark px-3 py-1 rounded-full font-mono">2018</span>
                    <h4 class="text-lg font-heading font-bold mt-4 mb-2 text-brand-dark">Quality &amp; Warehousing</h4>
                    <p class="text-gray-600 text-xs leading-relaxed font-body">Established centralized testing facility and expanded high-capacity industrial warehouse logistics.</p>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-gray-200/70 shadow-sm hover:shadow-md transition-shadow">
                    <span class="text-xs font-bold text-brand-yellow bg-brand-dark px-3 py-1 rounded-full font-mono">2024</span>
                    <h4 class="text-lg font-heading font-bold mt-4 mb-2 text-brand-dark">Global B2B Portal</h4>
                    <p class="text-gray-600 text-xs leading-relaxed font-body">Launched digital RFQ management platform for worldwide OEM supply chain delivery.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         CORE VALUES
         ═══════════════════════════════════════════════ -->
    <section class="py-24 bg-brand-dark text-white relative overflow-hidden">
        <div class="container mx-auto px-6 relative z-10">
            <div class="text-center mb-20 reveal-fade-up">
                <span class="inline-block px-3 py-1 rounded-lg bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-4">
                    Guiding Principles
                </span>
                <h2 class="text-4xl md:text-5xl font-heading font-bold">What Defines Our Standard</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

                <div class="bg-white/5 p-10 rounded-3xl border border-white/10 hover:border-brand-yellow transition-all duration-300 reveal-fade-up stagger-1 group">
                    <div class="w-16 h-16 bg-brand-yellow/10 rounded-2xl flex items-center justify-center mb-8 text-brand-yellow group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-handshake text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-heading font-bold mb-4">Integrity</h3>
                    <p class="text-brand-light/70 text-sm font-body leading-relaxed">We believe in transparent B2B relationships. Complete clarity on specifications, pricing, lead times, and genuine manufacturer documentation.</p>
                </div>

                <div class="bg-white/5 p-10 rounded-3xl border border-white/10 hover:border-brand-yellow transition-all duration-300 reveal-fade-up stagger-2 group">
                    <div class="w-16 h-16 bg-brand-yellow/10 rounded-2xl flex items-center justify-center mb-8 text-brand-yellow group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-microchip text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-heading font-bold mb-4">Excellence</h3>
                    <p class="text-brand-light/70 text-sm font-body leading-relaxed">Every part shipped undergoes strict quality verification. If a component does not meet OEM tolerance specifications, it never leaves our facility.</p>
                </div>

                <div class="bg-white/5 p-10 rounded-3xl border border-white/10 hover:border-brand-yellow transition-all duration-300 reveal-fade-up stagger-3 group">
                    <div class="w-16 h-16 bg-brand-yellow/10 rounded-2xl flex items-center justify-center mb-8 text-brand-yellow group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-users-gear text-3xl"></i>
                    </div>
                    <h3 class="text-2xl font-heading font-bold mb-4">Partnership</h3>
                    <p class="text-brand-light/70 text-sm font-body leading-relaxed">We operate as an extension of your procurement team, offering technical consultation and dedicated support for long-term industrial operations.</p>
                </div>

            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         LEADERSHIP
         ═══════════════════════════════════════════════ -->
    <section class="py-24 bg-white">
        <div class="container mx-auto px-6">
            <div class="text-center mb-16 reveal-fade-up">
                <span class="inline-block px-3 py-1 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-4">
                    Leadership Team
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-bold text-brand-dark">The Minds Behind Merchant Brothers</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 max-w-4xl mx-auto">

                <div class="group bg-gray-50 rounded-3xl p-6 border border-gray-100 hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-1">
                    <div class="relative mb-6 overflow-hidden rounded-2xl bg-brand-dark">
                        <img src="assets/images/hardik-nayi.jpg"
                             alt="Hardik Nayi - Technical Director & Co-Founder"
                             loading="lazy"
                             width="400"
                             height="320"
                             class="w-full h-[320px] object-cover object-center group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute bottom-0 left-0 right-0 p-6 bg-gradient-to-t from-brand-dark via-brand-dark/70 to-transparent text-white">
                            <h4 class="text-2xl font-heading font-bold">Hardik Nayi</h4>
                            <p class="text-brand-yellow text-xs font-subheading uppercase tracking-wider font-bold">Technical Director &amp; Co-Founder</p>
                        </div>
                    </div>
                    <p class="text-gray-600 italic text-sm font-body leading-relaxed text-center">"Engineering reliability is about anticipating operational bottlenecks before they stop your production line."</p>
                </div>

                <div class="group bg-gray-50 rounded-3xl p-6 border border-gray-100 hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-2">
                    <div class="relative mb-6 overflow-hidden rounded-2xl bg-brand-dark">
                        <div class="w-full h-[320px] bg-gradient-to-tr from-brand-dark via-brand-medium to-brand-light flex items-center justify-center text-white">
                            <i class="fa-solid fa-user-gear text-7xl text-white/40"></i>
                        </div>
                        <div class="absolute bottom-0 left-0 right-0 p-6 bg-gradient-to-t from-brand-dark to-transparent text-white">
                            <h4 class="text-2xl font-heading font-bold">Merchant Brothers Leadership</h4>
                            <p class="text-brand-yellow text-xs font-subheading uppercase tracking-wider font-bold">Strategic Supply &amp; Operations</p>
                        </div>
                    </div>
                    <p class="text-gray-600 italic text-sm font-body leading-relaxed text-center">"Global supply chains require unyielding trust. We build the bridge between quality manufacturing and industrial demand."</p>
                </div>

            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/components/footer.php'; ?>
