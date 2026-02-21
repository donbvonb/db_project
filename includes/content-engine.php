<?php
/**
 * Marketing Calendar - Template-Based Content Generation Engine
 *
 * Generates marketing briefs by combining event-type templates with category-specific variables.
 * No external AI API required - deterministic, fast, offline.
 */

class ContentEngine
{
    private PDO $db;
    private array $event;
    private array $category;
    private int $seed = 0;

    // --- Event Type Template Banks ---
    private array $templates = [
        'holiday' => [
            'themes' => [
                '{emoji} Celebrate {event_name} with {category_adj} {category_noun}',
                '{event_name} Special: {category_adj} {category_noun} for Everyone',
                'Make This {event_name} Unforgettable with {category_products}',
                'The Ultimate {event_name} {category_noun} Guide',
            ],
            'descriptions' => [
                '{event_name} is a time for celebration, and your audience is ready to engage. This is the perfect opportunity to {category_action}. Position your brand as part of the holiday spirit by creating content that resonates with the emotional significance of the day while showcasing your {category_products}.',
                'As {event_name} approaches, consumers are actively seeking ways to celebrate. Leverage this high-engagement period to {category_action}. Create content that blends holiday warmth with your brand message, making your {category_products} an essential part of the celebration.',
                '{event_name} presents a prime marketing window with heightened consumer attention and spending. Use this opportunity to {category_action} and connect with your audience through themed content that highlights your {category_products}.',
            ],
            'facebook' => [
                '{emoji} Happy {event_name}! {category_pitch} {cta} #Happy{event_slug} {hashtags_inline}',
                'Wishing everyone a wonderful {event_name}! {category_offer} {cta} {hashtags_inline}',
                'This {event_name}, treat yourself (or someone special) to {category_products}. {category_pitch} {cta} {hashtags_inline}',
            ],
            'instagram' => [
                "{emoji} Happy {event_name}! {emoji}\n\n{category_pitch}\n\n{bullet_benefits}\n\n{cta}\n\n{hashtags_block}",
                "{emoji} It's {event_name}!\n\n{category_offer}\n\nDouble-tap if you're celebrating! {emoji}\n\n{cta}\n\n{hashtags_block}",
                "{emoji} {event_name} vibes {emoji}\n\n{category_pitch}\n\nTag someone who needs to see this!\n\n{cta}\n\n{hashtags_block}",
            ],
            'twitter' => [
                '{emoji} Happy {event_name}! {category_short_pitch} {cta_short} {hashtags_short}',
                'This {event_name}, {category_offer_short}. {cta_short} {hashtags_short}',
                '{event_name} is here! {category_short_pitch} {emoji} {hashtags_short}',
            ],
            'email_subjects' => [
                '{emoji} Happy {event_name}! A Special {category_noun} Treat Awaits',
                '{event_name} {category_noun}: Don\'t Miss Our Celebration Specials',
                'Celebrate {event_name} with {category_adj} {category_products}',
                'Your {event_name} {category_noun} Guide Is Here {emoji}',
            ],
        ],
        'shopping' => [
            'themes' => [
                '{emoji} {event_name} Deals: {category_adj} {category_products} at Unbeatable Prices',
                'Your {event_name} {category_noun} Guide: Save Big on {category_products}',
                '{event_name}: {category_adj} Specials You Can\'t Miss',
                'Don\'t Miss Our {event_name} {category_adj} Blowout',
            ],
            'descriptions' => [
                '{event_name} is one of the biggest {category_context} opportunities of the year. With consumers actively looking for deals, this is the perfect time to {category_action}. Start your campaign early with teaser content, ramp up on the day itself, and follow up with extended deals to maximize ROI.',
                'Capitalize on {event_name} when purchase intent is at its peak. {category_adj} offers combined with urgency-driven messaging will drive conversions. Plan a multi-channel approach to {category_action} and capture deal-seekers across every touchpoint.',
                '{event_name} drives massive consumer spending across all channels. Position your {category_products} front and center with compelling offers to {category_action}. Use countdown timers, limited-quantity alerts, and exclusive previews to build anticipation.',
            ],
            'facebook' => [
                '{emoji} {event_name} is HERE! {category_offer} {cta} {hashtags_inline}',
                'Ready for {event_name}? We\'ve got {category_products} at prices you\'ll love! {cta} {hashtags_inline}',
                '{emoji} {event_name} ALERT: {category_offer} for a limited time only! {cta} {hashtags_inline}',
            ],
            'instagram' => [
                "{emoji} {event_name} SALE {emoji}\n\n{category_pitch}\n\n{bullet_benefits}\n\nLink in bio! {emoji}\n\n{hashtags_block}",
                "{emoji} {event_name} is ON!\n\n{category_offer}\n\nSave this post for later! {emoji}\n\n{cta}\n\n{hashtags_block}",
                "{emoji} THE WAIT IS OVER {emoji}\n\n{event_name} deals are LIVE!\n\n{bullet_benefits}\n\nTag your shopping buddy! {emoji}\n\n{hashtags_block}",
            ],
            'twitter' => [
                '{emoji} {event_name} deals are LIVE! {category_short_pitch} {cta_short} {hashtags_short}',
                '{event_name} SALE: {category_offer_short} {emoji} {cta_short} {hashtags_short}',
                'Don\'t sleep on our {event_name} deals! {category_short_pitch} {hashtags_short}',
            ],
            'email_subjects' => [
                '{emoji} {event_name}: Up to {discount}% Off {category_products}',
                'Your {event_name} {category_noun} Checklist (+ Exclusive Deals)',
                '{event_name} Starts NOW - {category_adj} Deals Inside {emoji}',
                'LAST CHANCE: {event_name} {category_products} Going Fast {emoji}',
            ],
        ],
        'social_media_day' => [
            'themes' => [
                '{emoji} It\'s {event_name}! Join the Celebration with {category_noun}',
                'Happy {event_name}: {category_adj} Ways to Celebrate',
                '{event_name} + {category_noun} = The Perfect Match {emoji}',
                'Celebrate {event_name} the {category_adj} Way',
            ],
            'descriptions' => [
                '{event_name} is a trending social media moment that your brand can leverage for authentic engagement. These themed days generate organic buzz and high shareability. Create fun, relatable content that connects {event_name} to your {category_products} in a natural way.',
                'Capitalize on the social media buzz around {event_name}. These themed days see massive hashtag engagement and sharing. Create lighthearted, shareable content to {category_action} while riding the trending wave.',
                '{event_name} is the perfect opportunity for social-first marketing. With millions of posts expected using related hashtags, your {category_noun} content can ride the trend to reach new audiences organically.',
            ],
            'facebook' => [
                '{emoji} Happy {event_name}! How are you celebrating? {category_pitch} {hashtags_inline}',
                'It\'s {event_name}! {category_pitch} Tell us your favorite in the comments! {emoji} {hashtags_inline}',
                '{emoji} Did you know it\'s {event_name}? Here\'s how we\'re celebrating: {category_offer} {hashtags_inline}',
            ],
            'instagram' => [
                "{emoji} Happy {event_name}! {emoji}\n\n{category_pitch}\n\nDouble-tap if you agree! {emoji}\n\nTag someone who needs to see this!\n\n{hashtags_block}",
                "{emoji} It's officially {event_name}!\n\n{category_pitch}\n\nWhat's YOUR favorite? Tell us below! {emoji}\n\n{hashtags_block}",
                "{emoji} Celebrating {event_name} the only way we know how {emoji}\n\n{category_offer}\n\nSave this post! {emoji}\n\n{hashtags_block}",
            ],
            'twitter' => [
                'Happy {event_name}! {emoji} {category_short_pitch} {hashtags_short}',
                'It\'s {event_name}! {category_offer_short} {emoji} {hashtags_short}',
                '{emoji} {event_name} mood: {category_short_pitch} {hashtags_short}',
            ],
            'email_subjects' => [
                '{emoji} It\'s {event_name}: A {category_adj} Way to Celebrate',
                'Happy {event_name}! Here\'s Something Special for You',
                '{event_name} + {category_noun} = A Match Made in Heaven {emoji}',
                'Don\'t Miss {event_name} - {category_adj} Vibes Inside {emoji}',
            ],
        ],
        'awareness_month' => [
            'themes' => [
                '{emoji} {event_name}: {category_adj} Support & Awareness All Month',
                'Join Us for {event_name}: Making a Difference with {category_noun}',
                '{event_name}: Your {category_adj} Guide to Getting Involved',
                'This Month We Stand for {event_name}',
            ],
            'descriptions' => [
                '{event_name} is a month-long opportunity to show your brand\'s values and connect with your community on a deeper level. Plan a sustained content campaign that educates, inspires, and invites participation. Use this time to {category_action} while demonstrating genuine commitment to the cause.',
                'Throughout {event_name}, consumers look for brands that share their values. This is your chance to {category_action} through purpose-driven content. Plan weekly themes, share educational content, partner with relevant organizations, and invite your audience to participate.',
                '{event_name} provides 30 days of content opportunities. Map out a content calendar within the calendar - week 1 for awareness, week 2 for education, week 3 for action, and week 4 for impact stories. Integrate your {category_products} authentically.',
            ],
            'facebook' => [
                '{emoji} This month is {event_name}! We\'re committed to {awareness_action}. {category_pitch} {hashtags_inline}',
                'Did you know? {awareness_fact} That\'s why {event_name} matters. {category_pitch} {hashtags_inline}',
                'We\'re proud to support {event_name}. Here\'s how you can get involved: {awareness_action} {hashtags_inline}',
            ],
            'instagram' => [
                "{emoji} {event_name} {emoji}\n\nThis month, we're raising awareness and taking action.\n\n{awareness_fact}\n\nHow are you getting involved? Share below! {emoji}\n\n{hashtags_block}",
                "{emoji} It's {event_name}\n\n{category_pitch}\n\n{awareness_tips}\n\nShare this post to spread awareness! {emoji}\n\n{hashtags_block}",
                "{emoji} Throughout {event_name}, we're committed to making a difference.\n\nFollow along this month for:\n{bullet_benefits}\n\n{hashtags_block}",
            ],
            'twitter' => [
                '{emoji} It\'s {event_name}. {awareness_fact_short} Let\'s raise awareness together. {hashtags_short}',
                'This month is {event_name}. {category_short_pitch} {hashtags_short}',
                'Proud to support {event_name}. {awareness_action_short} {emoji} {hashtags_short}',
            ],
            'email_subjects' => [
                '{emoji} {event_name}: How We\'re Making a Difference',
                'Join Us This Month for {event_name}',
                '{event_name}: {category_adj} Ways to Get Involved',
                'It\'s {event_name} - Here\'s How You Can Help {emoji}',
            ],
        ],
        'seasonal' => [
            'themes' => [
                '{emoji} {event_name}: {category_adj} Picks for the New Season',
                'Welcome the Season: {event_name} {category_noun} Refresh',
                '{event_name} Is Here: Time to {category_action_short}',
                'Seasonal Spotlight: {category_adj} {category_products} for {event_name}',
            ],
            'descriptions' => [
                '{event_name} marks a natural transition that your audience is already thinking about. Tap into the seasonal mindset to {category_action}. Refresh your content, update your offerings, and position your {category_products} as essential for the new season.',
                'Seasonal transitions drive consumer behavior changes. {event_name} is the ideal time to {category_action} with content that captures the excitement of something new. Showcase how your {category_products} fit the season.',
                'As {event_name} arrives, your audience is ready for change. This is your opportunity to {category_action} with fresh messaging and seasonal promotions that align with their current mindset.',
            ],
            'facebook' => [
                '{emoji} {event_name} is here! Time for a fresh start with {category_products}. {cta} {hashtags_inline}',
                'The season is changing, and so are our {category_products}! {category_pitch} {cta} {hashtags_inline}',
                '{emoji} New season, new {category_noun}! {category_offer} {cta} {hashtags_inline}',
            ],
            'instagram' => [
                "{emoji} {event_name} vibes {emoji}\n\n{category_pitch}\n\n{bullet_benefits}\n\nReady for the new season? {emoji}\n\n{cta}\n\n{hashtags_block}",
                "{emoji} New season alert!\n\n{event_name} is here and we've got your {category_noun} covered.\n\n{category_offer}\n\n{hashtags_block}",
                "{emoji} Seasonal refresh loading...\n\n{category_pitch}\n\nWhat are you most excited for this season? {emoji}\n\n{hashtags_block}",
            ],
            'twitter' => [
                '{emoji} {event_name} is here! {category_short_pitch} {cta_short} {hashtags_short}',
                'New season, new {category_noun}! {category_offer_short} {emoji} {hashtags_short}',
                '{event_name} mood: {category_short_pitch} {emoji} {hashtags_short}',
            ],
            'email_subjects' => [
                '{emoji} {event_name}: Fresh {category_products} You\'ll Love',
                'New Season, New {category_noun}: Your {event_name} Guide',
                '{event_name} Is Here - Refresh Your {category_noun} {emoji}',
                'Welcome to {event_name}: {category_adj} {category_products} Await',
            ],
        ],
        'custom' => [
            'themes' => [
                '{emoji} {event_name}: A {category_adj} Opportunity for Your Brand',
                'Mark Your Calendar: {event_name} {category_noun} Campaign',
                '{event_name} Campaign: {category_adj} Content That Converts',
                'Spotlight on {event_name}: Your {category_noun} Strategy',
            ],
            'descriptions' => [
                '{event_name} is a unique opportunity to connect with your audience. Use this moment to {category_action} with tailored content that speaks directly to your {audience_keyword} audience.',
                'Plan a targeted campaign around {event_name} to {category_action}. Focus on creating authentic content that showcases your {category_products} in a relevant context.',
                'This custom event gives you full creative control. Design a campaign for {event_name} that leverages your {category_products} to {category_action}.',
            ],
            'facebook' => [
                '{emoji} Mark your calendars: {event_name} is coming! {category_pitch} {cta} {hashtags_inline}',
                'Exciting things happening for {event_name}! {category_offer} {cta} {hashtags_inline}',
                '{emoji} Get ready for {event_name}! {category_pitch} Stay tuned for more! {hashtags_inline}',
            ],
            'instagram' => [
                "{emoji} {event_name} is here! {emoji}\n\n{category_pitch}\n\n{bullet_benefits}\n\n{cta}\n\n{hashtags_block}",
                "{emoji} Save the date: {event_name}\n\n{category_offer}\n\nFollow for updates!\n\n{hashtags_block}",
                "{emoji} Big things coming for {event_name}!\n\n{category_pitch}\n\n{hashtags_block}",
            ],
            'twitter' => [
                '{emoji} {event_name} is here! {category_short_pitch} {cta_short} {hashtags_short}',
                'Get ready for {event_name}! {category_offer_short} {emoji} {hashtags_short}',
                '{event_name}: {category_short_pitch} {hashtags_short}',
            ],
            'email_subjects' => [
                '{emoji} {event_name}: Something {category_adj} Is Coming',
                'You\'re Invited: {event_name} {category_noun} Event',
                '{event_name} Special: {category_adj} {category_products} Inside {emoji}',
                'Don\'t Miss {event_name} - {category_adj} Surprises Await',
            ],
        ],
    ];

    // --- Category Variable Banks ---
    private array $categoryVars = [
        'retail' => [
            'category_adj'         => ['Exclusive', 'Must-Have', 'Top-Rated', 'Best-Selling', 'Trending'],
            'category_noun'        => ['Shopping', 'Style', 'Collection', 'Essentials', 'Picks'],
            'category_products'    => ['Top Picks', 'Best Sellers', 'New Arrivals', 'Fan Favorites', 'Trending Items'],
            'category_context'     => ['shopping', 'retail', 'e-commerce', 'consumer spending'],
            'category_action'      => ['showcase your best products and drive conversions', 'capture deal-seekers with irresistible offers', 'boost sales with targeted promotions'],
            'category_action_short'=> ['Refresh Your Wardrobe', 'Shop the New Collection', 'Upgrade Your Style'],
            'category_offer'       => ['Score massive savings on our entire collection!', 'Get doorbusters + free shipping on orders over $50!', 'Unlock exclusive member-only deals!'],
            'category_offer_short' => ['Big savings available now', 'Exclusive deals inside', 'New arrivals just dropped'],
            'category_pitch'       => ['From must-have styles to everyday essentials, we\'ve got everything you need.', 'Discover curated picks at prices that make you smile.', 'Quality products, unbeatable prices - that\'s our promise.'],
            'category_short_pitch' => ['Massive savings across all categories.', 'Best deals of the season, right here.', 'New collection just launched.'],
            'bullet_benefits'      => ["- Free shipping on all orders\n- Easy 30-day returns\n- Exclusive member pricing", "- Up to 50% off bestsellers\n- Bundle deals available\n- Limited-time doorbusters", "- New arrivals weekly\n- Price match guarantee\n- Reward points on every purchase"],
            'cta'                  => ['Shop Now at [link]', 'Browse Deals at [link]', 'Claim Your Discount at [link]'],
            'cta_short'            => ['Shop now:', 'Don\'t miss out:', 'Grab yours:'],
            'discount'             => ['20', '30', '40', '50'],
            'emoji'                => ['🛍️', '🔥', '✨', '💰', '🎉', '🏷️'],
            'audience_keyword'     => ['shoppers', 'deal-seekers', 'style-conscious'],
            'awareness_action'     => ['supporting ethical shopping and sustainable retail practices', 'highlighting small businesses and local artisans'],
            'awareness_fact'       => ['Small businesses create 2 out of every 3 new jobs in the U.S.', 'Conscious consumerism is on the rise, with 73% of consumers willing to change habits.'],
            'awareness_fact_short' => ['Conscious shopping makes a real difference.', 'Your choices shape the market.'],
            'awareness_action_short'=> ['Shop consciously.', 'Support small businesses.'],
            'awareness_tips'       => ["Tips for mindful shopping:\n- Support local businesses\n- Choose quality over quantity\n- Look for sustainable brands"],
        ],
        'saas' => [
            'category_adj'         => ['Powerful', 'Enterprise-Ready', 'Next-Gen', 'Innovative', 'Scalable'],
            'category_noun'        => ['Software', 'Platform', 'Solution', 'Tools', 'Technology'],
            'category_products'    => ['Plans', 'Subscriptions', 'Enterprise Licenses', 'Premium Features', 'Integrations'],
            'category_context'     => ['software purchasing', 'tech investment', 'digital transformation'],
            'category_action'      => ['highlight your ROI advantages and convert trial users', 'demonstrate platform value with compelling use cases', 'offer limited-time pricing to accelerate pipeline'],
            'category_action_short'=> ['Level Up Your Stack', 'Upgrade Your Workflow', 'Transform Your Process'],
            'category_offer'       => ['Get 3 months free on annual plans!', 'Upgrade to Enterprise at Startup pricing!', 'Try Premium free for 30 days - no card required!'],
            'category_offer_short' => ['3 months free on annual plans', 'Premium trial available', 'Special pricing today only'],
            'category_pitch'       => ['Scale your team\'s productivity with tools built for modern workflows.', 'Join 10,000+ teams who transformed their operations with our platform.', 'Work smarter, not harder - with features designed for growth.'],
            'category_short_pitch' => ['Boost productivity by 10x.', 'Built for modern teams.', 'Scale without complexity.'],
            'bullet_benefits'      => ["- 99.9% uptime guarantee\n- Unlimited integrations\n- 24/7 priority support", "- Setup in under 5 minutes\n- SOC 2 certified\n- Scales with your team", "- AI-powered automation\n- Real-time analytics\n- Enterprise security"],
            'cta'                  => ['Start Free Trial at [link]', 'See Demo at [link]', 'Get Started at [link]'],
            'cta_short'            => ['Try free:', 'See demo:', 'Learn more:'],
            'discount'             => ['20', '25', '30', '40'],
            'emoji'                => ['🚀', '💡', '⚡', '🔧', '📊', '🎯'],
            'audience_keyword'     => ['teams', 'decision-makers', 'tech leaders'],
            'awareness_action'     => ['promoting digital literacy and accessible technology for all', 'supporting open-source communities and tech education'],
            'awareness_fact'       => ['Digital transformation can improve efficiency by up to 40%.', 'Companies using modern SaaS tools report 3x faster growth.'],
            'awareness_fact_short' => ['Tech empowers growth.', 'Modern tools, modern results.'],
            'awareness_action_short'=> ['Embrace digital transformation.', 'Invest in your tech stack.'],
            'awareness_tips'       => ["Tech wellness tips:\n- Audit your tool stack quarterly\n- Automate repetitive tasks\n- Invest in team training"],
        ],
        'food-beverage' => [
            'category_adj'         => ['Delicious', 'Fresh', 'Artisanal', 'Mouth-Watering', 'Handcrafted'],
            'category_noun'        => ['Menu', 'Flavors', 'Cuisine', 'Dining', 'Bites'],
            'category_products'    => ['Seasonal Specials', 'New Menu Items', 'Chef\'s Favorites', 'Best Sellers', 'Limited-Edition Flavors'],
            'category_context'     => ['dining', 'food industry', 'culinary'],
            'category_action'      => ['drive foot traffic with irresistible seasonal specials', 'build community around shared food experiences', 'launch new menu items with buzz-worthy content'],
            'category_action_short'=> ['Try Something New', 'Taste the Season', 'Explore Our Menu'],
            'category_offer'       => ['Try our new seasonal menu - available for a limited time!', 'Order online and get free delivery on your first order!', 'Book a table and enjoy a complimentary appetizer!'],
            'category_offer_short' => ['New seasonal menu out now', 'Free delivery today', 'Special tasting menu available'],
            'category_pitch'       => ['Made with love, served with passion. Taste the difference quality makes.', 'From farm to table, every bite tells a story.', 'Life\'s too short for boring food. Come taste what everyone\'s talking about.'],
            'category_short_pitch' => ['Fresh. Local. Delicious.', 'Every bite is an experience.', 'Taste what\'s trending.'],
            'bullet_benefits'      => ["- Locally sourced ingredients\n- New specials every week\n- Online ordering available", "- Dine-in, takeout, or delivery\n- Catering available\n- Loyalty rewards program", "- Seasonal menu updates\n- Dietary options (vegan, GF)\n- Private dining available"],
            'cta'                  => ['Order Now at [link]', 'Reserve a Table at [link]', 'View Menu at [link]'],
            'cta_short'            => ['Order now:', 'Reserve today:', 'View menu:'],
            'discount'             => ['10', '15', '20', '25'],
            'emoji'                => ['🍽️', '🔥', '😋', '🍕', '☕', '🥂'],
            'audience_keyword'     => ['foodies', 'families', 'food lovers'],
            'awareness_action'     => ['fighting food insecurity and supporting local food banks', 'promoting sustainable sourcing and reducing food waste'],
            'awareness_fact'       => ['1 in 8 Americans faces food insecurity.', 'Supporting local farms reduces carbon footprint by up to 30%.'],
            'awareness_fact_short' => ['Good food brings people together.', 'Eat local, think global.'],
            'awareness_action_short'=> ['Support local food banks.', 'Choose sustainable dining.'],
            'awareness_tips'       => ["Sustainable food tips:\n- Choose local ingredients\n- Reduce food waste\n- Support community food programs"],
        ],
        'healthcare' => [
            'category_adj'         => ['Compassionate', 'Expert', 'Trusted', 'Holistic', 'Evidence-Based'],
            'category_noun'        => ['Care', 'Wellness', 'Health', 'Treatment', 'Services'],
            'category_products'    => ['Health Services', 'Wellness Programs', 'Treatment Plans', 'Care Packages', 'Consultations'],
            'category_context'     => ['healthcare', 'wellness', 'medical'],
            'category_action'      => ['build trust through educational health content', 'connect patients with accessible care resources', 'promote preventive health and wellness programs'],
            'category_action_short'=> ['Prioritize Your Health', 'Start Your Wellness Journey', 'Take Care of Yourself'],
            'category_offer'       => ['Schedule your free health consultation today!', 'New patients receive a complimentary wellness assessment!', 'Join our wellness program and get your first month free!'],
            'category_offer_short' => ['Free consultations available', 'Wellness assessments now booking', 'New patient specials'],
            'category_pitch'       => ['Your health is our priority. Compassionate care you can count on.', 'Empowering you with the knowledge and care you deserve.', 'Modern healthcare with a personal touch.'],
            'category_short_pitch' => ['Your health matters most.', 'Compassionate care, always.', 'Health starts here.'],
            'bullet_benefits'      => ["- Board-certified providers\n- Same-day appointments\n- Telehealth available", "- Personalized treatment plans\n- Insurance accepted\n- Preventive care focus", "- Holistic approach\n- Family-friendly\n- Extended hours available"],
            'cta'                  => ['Book Appointment at [link]', 'Learn More at [link]', 'Start Your Journey at [link]'],
            'cta_short'            => ['Book now:', 'Learn more:', 'Get started:'],
            'discount'             => ['10', '15', '20'],
            'emoji'                => ['💚', '🏥', '🩺', '💪', '🌿', '❤️'],
            'audience_keyword'     => ['patients', 'health-seekers', 'families'],
            'awareness_action'     => ['raising awareness for preventive health and early screening', 'providing free health resources and community education'],
            'awareness_fact'       => ['Preventive care can reduce chronic disease risk by up to 70%.', 'Regular check-ups save lives - early detection is key.'],
            'awareness_fact_short' => ['Prevention is the best medicine.', 'Early detection saves lives.'],
            'awareness_action_short'=> ['Schedule your screening.', 'Prioritize preventive care.'],
            'awareness_tips'       => ["Health awareness tips:\n- Schedule annual check-ups\n- Stay up to date on screenings\n- Practice mindfulness daily"],
        ],
        'real-estate' => [
            'category_adj'         => ['Dream', 'Premium', 'Exclusive', 'Stunning', 'Move-In Ready'],
            'category_noun'        => ['Homes', 'Properties', 'Real Estate', 'Listings', 'Living'],
            'category_products'    => ['New Listings', 'Open Houses', 'Dream Homes', 'Investment Properties', 'Featured Properties'],
            'category_context'     => ['real estate', 'property', 'housing market'],
            'category_action'      => ['showcase properties with engaging virtual tours and stories', 'connect buyers with their dream homes through targeted content', 'build authority as the local market expert'],
            'category_action_short'=> ['Find Your Dream Home', 'Explore New Listings', 'Discover Your Neighborhood'],
            'category_offer'       => ['Schedule your free home valuation today!', 'View our latest open houses this weekend!', 'Get your personalized home search started - it\'s free!'],
            'category_offer_short' => ['Free home valuations', 'Open houses this weekend', 'New listings just added'],
            'category_pitch'       => ['Finding your perfect home shouldn\'t be stressful. Let us guide you every step of the way.', 'From first viewing to closing day, we make home buying seamless.', 'Your dream home is closer than you think.'],
            'category_short_pitch' => ['Dream homes, real results.', 'Your local market expert.', 'Home is where the heart is.'],
            'bullet_benefits'      => ["- Expert local knowledge\n- Virtual tours available\n- No-obligation consultations", "- First-time buyer programs\n- Investment analysis\n- Negotiation expertise", "- Staging & photography included\n- Market trend reports\n- Neighborhood guides"],
            'cta'                  => ['View Listings at [link]', 'Schedule Viewing at [link]', 'Get Free Valuation at [link]'],
            'cta_short'            => ['View listings:', 'Book a tour:', 'Get started:'],
            'discount'             => ['0', '0', '0'],
            'emoji'                => ['🏠', '🔑', '🏡', '✨', '📍', '🎊'],
            'audience_keyword'     => ['homebuyers', 'investors', 'families'],
            'awareness_action'     => ['supporting affordable housing initiatives and community development', 'educating first-time buyers on the path to homeownership'],
            'awareness_fact'       => ['Homeownership remains the #1 wealth-building tool for families.', 'The housing market reflects community health and growth.'],
            'awareness_fact_short' => ['Home is your best investment.', 'Communities thrive with homeownership.'],
            'awareness_action_short'=> ['Explore homeownership.', 'Support affordable housing.'],
            'awareness_tips'       => ["Homebuying tips:\n- Get pre-approved early\n- Research neighborhoods\n- Work with a trusted agent"],
        ],
        'fitness' => [
            'category_adj'         => ['High-Energy', 'Transformative', 'Results-Driven', 'Empowering', 'Dynamic'],
            'category_noun'        => ['Fitness', 'Training', 'Workouts', 'Performance', 'Wellness'],
            'category_products'    => ['Memberships', 'Training Programs', 'Gear', 'Classes', 'Challenges'],
            'category_context'     => ['fitness', 'health & wellness', 'athletic'],
            'category_action'      => ['inspire new fitness goals with motivational content', 'drive membership sign-ups with challenge campaigns', 'showcase transformation stories and community wins'],
            'category_action_short'=> ['Level Up Your Fitness', 'Start Your Transformation', 'Crush Your Goals'],
            'category_offer'       => ['Join now and get your first month FREE!', 'Sign up for our 30-day challenge - no commitment required!', 'New members: 50% off enrollment + free personal training session!'],
            'category_offer_short' => ['First month free', '30-day challenge starts now', 'Special enrollment pricing'],
            'category_pitch'       => ['Your journey starts with a single step. Let\'s take it together.', 'Stronger every day. That\'s our promise to you.', 'Results happen when preparation meets dedication.'],
            'category_short_pitch' => ['Your strongest self awaits.', 'Let\'s crush goals together.', 'Every rep counts.'],
            'bullet_benefits'      => ["- Expert-led classes\n- State-of-the-art equipment\n- Flexible membership plans", "- Personal training available\n- Nutrition coaching included\n- Community support 24/7", "- 30-day money-back guarantee\n- App-based workout tracking\n- Group challenges monthly"],
            'cta'                  => ['Join Now at [link]', 'Start Free Trial at [link]', 'Sign Up Today at [link]'],
            'cta_short'            => ['Join now:', 'Start today:', 'Let\'s go:'],
            'discount'             => ['25', '30', '40', '50'],
            'emoji'                => ['💪', '🏋️', '🔥', '⚡', '🏆', '🎯'],
            'audience_keyword'     => ['athletes', 'fitness enthusiasts', 'health-seekers'],
            'awareness_action'     => ['promoting physical and mental health through accessible fitness', 'making fitness inclusive and welcoming for all body types'],
            'awareness_fact'       => ['Just 30 minutes of daily exercise can reduce depression by 26%.', 'Regular physical activity adds an average of 7 years to your life.'],
            'awareness_fact_short' => ['Movement is medicine.', 'Fitness transforms lives.'],
            'awareness_action_short'=> ['Move your body daily.', 'Every step counts.'],
            'awareness_tips'       => ["Fitness tips for everyone:\n- Start with 20 min/day\n- Find a workout buddy\n- Celebrate small wins"],
        ],
        'education' => [
            'category_adj'         => ['Expert-Led', 'Comprehensive', 'Career-Boosting', 'Accessible', 'Cutting-Edge'],
            'category_noun'        => ['Learning', 'Courses', 'Education', 'Knowledge', 'Skills'],
            'category_products'    => ['Courses', 'Certifications', 'Programs', 'Workshops', 'Training'],
            'category_context'     => ['education', 'professional development', 'learning'],
            'category_action'      => ['drive enrollment with compelling course previews', 'build authority through free educational content', 'showcase student success stories and outcomes'],
            'category_action_short'=> ['Start Learning Today', 'Advance Your Career', 'Unlock New Skills'],
            'category_offer'       => ['Enroll now and get 30% off your first course!', 'Free introductory workshop this week!', 'Scholarship applications now open - limited spots!'],
            'category_offer_short' => ['30% off enrollment', 'Free workshop this week', 'Scholarships available'],
            'category_pitch'       => ['The best investment you can make is in yourself. Start learning today.', 'Expert instructors, real-world skills, career-changing results.', 'Learn at your own pace with courses designed for your success.'],
            'category_short_pitch' => ['Invest in yourself.', 'Skills that pay off.', 'Learn. Grow. Succeed.'],
            'bullet_benefits'      => ["- Self-paced learning\n- Industry-recognized certificates\n- Expert instructors", "- Hands-on projects\n- Career support included\n- Lifetime access", "- Live Q&A sessions\n- Peer community\n- Money-back guarantee"],
            'cta'                  => ['Enroll Now at [link]', 'Start Learning at [link]', 'View Courses at [link]'],
            'cta_short'            => ['Enroll now:', 'Start learning:', 'Join today:'],
            'discount'             => ['20', '25', '30', '40'],
            'emoji'                => ['📚', '🎓', '💡', '🌟', '🧠', '✏️'],
            'audience_keyword'     => ['students', 'professionals', 'career changers'],
            'awareness_action'     => ['making quality education accessible to all learners', 'supporting lifelong learning and skill development'],
            'awareness_fact'       => ['Lifelong learners earn 20% more over their careers.', 'Online education has made learning accessible to 1.6 billion students.'],
            'awareness_fact_short' => ['Learning never stops.', 'Education changes everything.'],
            'awareness_action_short'=> ['Never stop learning.', 'Invest in education.'],
            'awareness_tips'       => ["Learning tips:\n- Set aside 30 min daily\n- Join study groups\n- Apply skills immediately"],
        ],
        'beauty' => [
            'category_adj'         => ['Gorgeous', 'Luxurious', 'Radiant', 'Trending', 'Glow-Worthy'],
            'category_noun'        => ['Beauty', 'Skincare', 'Glam', 'Self-Care', 'Looks'],
            'category_products'    => ['Bestsellers', 'New Launches', 'Skincare Sets', 'Makeup Essentials', 'Limited Editions'],
            'category_context'     => ['beauty', 'personal care', 'cosmetics'],
            'category_action'      => ['inspire beauty routines with tutorial content', 'drive product launches with before/after transformations', 'build community through user-generated beauty content'],
            'category_action_short'=> ['Glow Up', 'Refresh Your Routine', 'Discover Your Look'],
            'category_offer'       => ['Get a free deluxe sample with any purchase!', 'Buy 2, get 1 free on all bestsellers!', 'New customers: 20% off your first order + free shipping!'],
            'category_offer_short' => ['Free gifts with purchase', 'BOGO on bestsellers', '20% off first order'],
            'category_pitch'       => ['Because you deserve to feel beautiful, inside and out.', 'Clean ingredients, stunning results. That\'s our beauty philosophy.', 'Your skin, your rules. Products that work as hard as you do.'],
            'category_short_pitch' => ['Glow from within.', 'Beauty that empowers.', 'Your best skin awaits.'],
            'bullet_benefits'      => ["- Clean, cruelty-free formulas\n- Dermatologist tested\n- Free samples with every order", "- Personalized routines\n- Vegan & sustainable\n- Results in 2 weeks", "- Expert beauty advice\n- Easy returns\n- Rewards on every purchase"],
            'cta'                  => ['Shop the Look at [link]', 'Try It Now at [link]', 'Get Your Glow at [link]'],
            'cta_short'            => ['Shop now:', 'Try it:', 'Get yours:'],
            'discount'             => ['15', '20', '25', '30'],
            'emoji'                => ['✨', '💄', '🌸', '💅', '🌟', '💕'],
            'audience_keyword'     => ['beauty lovers', 'skincare enthusiasts', 'self-care advocates'],
            'awareness_action'     => ['promoting self-care, body positivity, and inclusive beauty standards', 'supporting clean beauty and sustainable packaging initiatives'],
            'awareness_fact'       => ['The clean beauty movement has grown 75% in the last 3 years.', 'Self-care practices reduce stress by up to 68%.'],
            'awareness_fact_short' => ['Self-care is not selfish.', 'Clean beauty = better beauty.'],
            'awareness_action_short'=> ['Practice self-care daily.', 'Choose clean beauty.'],
            'awareness_tips'       => ["Self-care routine:\n- Cleanse, tone, moisturize daily\n- Wear SPF every day\n- Take time for yourself"],
        ],
        'finance' => [
            'category_adj'         => ['Smart', 'Secure', 'Strategic', 'Growth-Oriented', 'Trusted'],
            'category_noun'        => ['Finance', 'Banking', 'Investments', 'Planning', 'Savings'],
            'category_products'    => ['Financial Plans', 'Savings Accounts', 'Investment Portfolios', 'Insurance Plans', 'Advisory Services'],
            'category_context'     => ['financial services', 'personal finance', 'wealth management'],
            'category_action'      => ['build trust through educational financial content', 'drive consultations with timely financial planning resources', 'position your brand as a reliable financial partner'],
            'category_action_short'=> ['Secure Your Future', 'Plan Smarter', 'Grow Your Wealth'],
            'category_offer'       => ['Schedule your free financial consultation today!', 'Open a new account and earn a $200 bonus!', 'Get your free retirement planning guide!'],
            'category_offer_short' => ['Free consultation available', '$200 new account bonus', 'Free planning guide'],
            'category_pitch'       => ['Your financial future starts with a single smart decision. Let\'s make it together.', 'Building wealth isn\'t luck - it\'s strategy. We\'ll show you the way.', 'Security, growth, peace of mind. That\'s what we deliver.'],
            'category_short_pitch' => ['Smart money moves start here.', 'Your financial partner.', 'Plan today, prosper tomorrow.'],
            'bullet_benefits'      => ["- No hidden fees\n- FDIC insured\n- Expert advisors available", "- Personalized strategies\n- Tax-efficient planning\n- 24/7 digital access", "- Competitive rates\n- Financial literacy resources\n- Retirement planning tools"],
            'cta'                  => ['Get a Quote at [link]', 'Schedule Consultation at [link]', 'Open Account at [link]'],
            'cta_short'            => ['Learn more:', 'Get started:', 'Plan ahead:'],
            'discount'             => ['0', '0', '0'],
            'emoji'                => ['💰', '📈', '🏦', '💎', '🎯', '🔒'],
            'audience_keyword'     => ['investors', 'business owners', 'families'],
            'awareness_action'     => ['promoting financial literacy and accessible financial education', 'supporting underbanked communities with free resources'],
            'awareness_fact'       => ['Only 57% of Americans are financially literate.', 'Starting to save $50/month at age 25 can grow to $100K+ by retirement.'],
            'awareness_fact_short' => ['Financial literacy changes lives.', 'Start saving early.'],
            'awareness_action_short'=> ['Educate yourself financially.', 'Start your savings journey.'],
            'awareness_tips'       => ["Financial tips:\n- Create a monthly budget\n- Build an emergency fund\n- Start investing early"],
        ],
        'nonprofit' => [
            'category_adj'         => ['Impactful', 'Community-Driven', 'Life-Changing', 'Heartfelt', 'Mission-Focused'],
            'category_noun'        => ['Mission', 'Cause', 'Impact', 'Community', 'Movement'],
            'category_products'    => ['Programs', 'Initiatives', 'Campaigns', 'Services', 'Resources'],
            'category_context'     => ['nonprofit', 'social impact', 'community service'],
            'category_action'      => ['amplify your mission through compelling storytelling', 'drive donations with impact-driven campaigns', 'build volunteer engagement through community content'],
            'category_action_short'=> ['Make a Difference', 'Join Our Mission', 'Change Lives'],
            'category_offer'       => ['Every dollar makes a difference. Donate today and we\'ll match it!', 'Volunteer this weekend and help us change lives!', 'Join our monthly giving program and create lasting impact!'],
            'category_offer_short' => ['Donations matched today', 'Volunteer spots available', 'Monthly giving program open'],
            'category_pitch'       => ['Together, we can create change that lasts. Your support makes it possible.', 'Every action counts. Join thousands of supporters making a real difference.', 'Behind every number is a life changed. Be part of our story.'],
            'category_short_pitch' => ['Change starts with you.', 'Every gift matters.', 'Together we make an impact.'],
            'bullet_benefits'      => ["- 100% of donations fund programs\n- Tax-deductible contributions\n- Monthly impact reports", "- Volunteer opportunities\n- Corporate matching available\n- Transparent finances", "- Community events\n- Direct impact stories\n- Multiple ways to give"],
            'cta'                  => ['Donate Now at [link]', 'Volunteer Today at [link]', 'Learn More at [link]'],
            'cta_short'            => ['Donate now:', 'Join us:', 'Help today:'],
            'discount'             => ['0', '0', '0'],
            'emoji'                => ['❤️', '🌍', '🙏', '✊', '🤝', '🌱'],
            'audience_keyword'     => ['donors', 'volunteers', 'advocates'],
            'awareness_action'     => ['amplifying voices and driving meaningful change in our communities', 'connecting supporters with volunteer opportunities and impact stories'],
            'awareness_fact'       => ['Nonprofits contribute $1.5 trillion to the U.S. economy annually.', 'Volunteering improves both mental health and community bonds.'],
            'awareness_fact_short' => ['Your support changes lives.', 'Giving back feels good.'],
            'awareness_action_short'=> ['Give what you can.', 'Volunteer your time.'],
            'awareness_tips'       => ["Ways to get involved:\n- Donate what you can\n- Volunteer locally\n- Share our mission"],
        ],
    ];

    // --- Campaign Ideas Bank ---
    private array $campaignIdeas = [
        'holiday' => [
            ['title' => 'Countdown Campaign', 'description' => 'Create a countdown series on social media leading up to the event with daily reveals, tips, or offers.'],
            ['title' => 'User-Generated Content Contest', 'description' => 'Invite customers to share their holiday moments with your brand for a chance to win prizes.'],
            ['title' => 'Gift Guide', 'description' => 'Create a curated gift guide featuring your products/services organized by recipient, budget, or theme.'],
        ],
        'shopping' => [
            ['title' => 'Early Access VIP Sale', 'description' => 'Give email subscribers or loyalty members early access to deals before the general public.'],
            ['title' => 'Flash Sale Series', 'description' => 'Run hourly or daily flash sales to create urgency and keep customers checking back.'],
            ['title' => 'Bundle & Save', 'description' => 'Create exclusive product bundles at a discount to increase average order value.'],
        ],
        'social_media_day' => [
            ['title' => 'Interactive Poll/Quiz', 'description' => 'Create a fun poll or quiz related to the theme and share results to drive engagement.'],
            ['title' => 'Behind-the-Scenes Content', 'description' => 'Show your team celebrating the day with authentic, relatable behind-the-scenes content.'],
            ['title' => 'Collaboration Post', 'description' => 'Partner with a complementary brand or influencer for a cross-promotional themed post.'],
        ],
        'awareness_month' => [
            ['title' => 'Weekly Education Series', 'description' => 'Publish one educational piece per week throughout the month covering different aspects of the cause.'],
            ['title' => 'Donation Match Campaign', 'description' => 'Match customer donations or pledge a percentage of sales to a related charity during the month.'],
            ['title' => 'Expert Interview Series', 'description' => 'Feature interviews with experts, advocates, or community members related to the cause.'],
        ],
        'seasonal' => [
            ['title' => 'Seasonal Collection Launch', 'description' => 'Launch a new seasonal collection or service lineup with a themed reveal campaign.'],
            ['title' => 'Refresh & Reset Campaign', 'description' => 'Position your brand as part of the seasonal refresh mindset with new-beginning messaging.'],
            ['title' => 'Seasonal Tips Content', 'description' => 'Share practical seasonal tips that relate to your product/service to provide value and build authority.'],
        ],
        'custom' => [
            ['title' => 'Themed Content Blitz', 'description' => 'Create a multi-platform content blitz with posts, stories, and emails all centered on the event theme.'],
            ['title' => 'Community Engagement Event', 'description' => 'Host a virtual or in-person event tied to the occasion to deepen customer relationships.'],
            ['title' => 'Limited-Time Offer', 'description' => 'Create an exclusive, time-limited offer tied to the event to drive urgency and conversions.'],
        ],
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function generate(int $eventId, int $categoryId): array
    {
        // Load event
        $stmt = $this->db->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$eventId]);
        $this->event = $stmt->fetch();
        if (!$this->event) {
            return ['error' => 'Event not found'];
        }

        // Load category
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$categoryId]);
        $this->category = $stmt->fetch();
        if (!$this->category) {
            return ['error' => 'Category not found'];
        }

        // Seed deterministic selection based on event+category combo
        $this->seed = abs(crc32($eventId . '-' . $categoryId));

        $type = $this->event['event_type'];
        $catSlug = $this->category['slug'];

        // Build variable set
        $vars = $this->buildVariableSet($type, $catSlug);

        // Generate each section
        $theme = $this->fillTemplate($this->pickTemplate($type, 'themes'), $vars);
        $description = $this->fillTemplate($this->pickTemplate($type, 'descriptions'), $vars);

        $facebookPosts = [];
        for ($i = 0; $i < 3; $i++) {
            $this->seed = abs(crc32($eventId . '-' . $categoryId . '-fb-' . $i));
            $facebookPosts[] = $this->fillTemplate($this->pickTemplate($type, 'facebook'), $vars);
        }

        $instagramPosts = [];
        for ($i = 0; $i < 3; $i++) {
            $this->seed = abs(crc32($eventId . '-' . $categoryId . '-ig-' . $i));
            $instagramPosts[] = $this->fillTemplate($this->pickTemplate($type, 'instagram'), $vars);
        }

        $twitterPosts = [];
        for ($i = 0; $i < 3; $i++) {
            $this->seed = abs(crc32($eventId . '-' . $categoryId . '-tw-' . $i));
            $post = $this->fillTemplate($this->pickTemplate($type, 'twitter'), $vars);
            // Ensure Twitter posts stay under 280 chars
            if (mb_strlen($post) > 280) {
                $post = mb_substr($post, 0, 277) . '...';
            }
            $twitterPosts[] = $post;
        }

        $emailSubjects = [];
        for ($i = 0; $i < 2; $i++) {
            $this->seed = abs(crc32($eventId . '-' . $categoryId . '-em-' . $i));
            $emailSubjects[] = $this->fillTemplate($this->pickTemplate($type, 'email_subjects'), $vars);
        }

        $hashtags = $this->buildHashtags($type, $catSlug);
        $timeline = $this->buildTimeline();
        $ideas = $this->campaignIdeas[$type] ?? $this->campaignIdeas['custom'];

        return [
            'event_id'             => $eventId,
            'category_id'          => $categoryId,
            'event_title'          => $this->event['title'],
            'category_name'        => $this->category['name'],
            'campaign_theme'       => $theme,
            'campaign_description' => $description,
            'social_facebook'      => $facebookPosts,
            'social_instagram'     => $instagramPosts,
            'social_twitter'       => $twitterPosts,
            'email_subjects'       => $emailSubjects,
            'hashtags'             => $hashtags,
            'campaign_ideas'       => $ideas,
            'timeline'             => $timeline,
        ];
    }

    private function buildVariableSet(string $type, string $catSlug): array
    {
        $catVars = $this->categoryVars[$catSlug] ?? $this->categoryVars['retail'];
        $eventHashtags = json_decode($this->event['hashtags'] ?? '[]', true) ?: [];

        // Static vars from the event itself
        $vars = array_merge($catVars, [
            'event_name'     => $this->event['title'],
            'event_slug'     => str_replace([' ', '-', '\''], '', ucwords($this->event['title'])),
            'event_date'     => date('F j', strtotime($this->event['event_date'])),
            'hashtags_inline'=> implode(' ', array_slice($eventHashtags, 0, 3)),
            'hashtags_short' => implode(' ', array_slice($eventHashtags, 0, 2)),
            'hashtags_block' => implode(' ', $eventHashtags),
        ]);

        return $vars;
    }

    /**
     * Deterministic pseudo-random number using the seed (no deprecated mt_ functions)
     */
    private function seededIndex(int $max): int
    {
        if ($max <= 0) return 0;
        $this->seed = ($this->seed * 1103515245 + 12345) & 0x7fffffff;
        return $this->seed % ($max + 1);
    }

    private function pickTemplate(string $type, string $section): string
    {
        $bank = $this->templates[$type][$section] ?? $this->templates['custom'][$section] ?? [];
        if (empty($bank)) return '';
        return $bank[$this->seededIndex(count($bank) - 1)];
    }

    private function fillTemplate(string $template, array $vars): string
    {
        return preg_replace_callback('/\{(\w+)\}/', function ($matches) use ($vars) {
            $key = $matches[1];
            if (!isset($vars[$key])) return $matches[0];
            $value = $vars[$key];
            if (is_array($value)) {
                return $value[$this->seededIndex(count($value) - 1)];
            }
            return (string) $value;
        }, $template);
    }

    private function buildHashtags(string $type, string $catSlug): array
    {
        $eventTags = json_decode($this->event['hashtags'] ?? '[]', true) ?: [];

        // Category-specific hashtags
        $catHashtags = [
            'retail'        => ['#ShopLocal', '#RetailTherapy', '#DealAlert', '#ShoppingSpree', '#NewArrivals'],
            'saas'          => ['#SaaS', '#TechDeals', '#Productivity', '#DigitalTransformation', '#StartupLife'],
            'food-beverage' => ['#Foodie', '#FoodLover', '#EatLocal', '#Yummy', '#FoodPhotography'],
            'healthcare'    => ['#HealthMatters', '#Wellness', '#SelfCare', '#HealthyLiving', '#MentalHealth'],
            'real-estate'   => ['#DreamHome', '#RealEstate', '#HomeOwnership', '#JustListed', '#OpenHouse'],
            'fitness'       => ['#FitnessGoals', '#GymLife', '#WorkoutMotivation', '#FitFam', '#NeverGiveUp'],
            'education'     => ['#Learning', '#Education', '#SkillUp', '#OnlineLearning', '#CareerGrowth'],
            'beauty'        => ['#BeautyTips', '#Skincare', '#GlowUp', '#MakeupLover', '#SelfCare'],
            'finance'       => ['#FinancialFreedom', '#MoneyTips', '#Investing', '#SmartMoney', '#WealthBuilding'],
            'nonprofit'     => ['#DoGood', '#GiveBack', '#MakeADifference', '#Community', '#Volunteer'],
        ];

        $typeTags = [
            'holiday'          => ['#HolidayVibes', '#Celebration'],
            'shopping'         => ['#Sale', '#Deals', '#SaveBig'],
            'social_media_day' => ['#TrendingNow', '#Viral'],
            'awareness_month'  => ['#Awareness', '#SpreadTheWord'],
            'seasonal'         => ['#NewSeason', '#SeasonalVibes'],
            'custom'           => ['#Marketing', '#BrandStrategy'],
        ];

        $all = array_merge(
            $eventTags,
            $catHashtags[$catSlug] ?? [],
            $typeTags[$type] ?? []
        );

        // Add composite hashtags
        $eventSlug = str_replace([' ', '-', '\'', '.'], '', ucwords($this->event['title']));
        $catShort = ucfirst(str_replace('-', '', $catSlug));
        $all[] = '#' . $eventSlug;
        $all[] = '#' . $eventSlug . $catShort;

        // Deduplicate (case-insensitive) and limit
        $seen = [];
        $unique = [];
        foreach ($all as $tag) {
            $lower = strtolower($tag);
            if (!isset($seen[$lower])) {
                $seen[$lower] = true;
                $unique[] = $tag;
            }
        }

        return array_slice($unique, 0, 18);
    }

    private function buildTimeline(): array
    {
        $eventDate = new DateTime($this->event['event_date']);
        $prepDays = $this->event['prep_days_before'] ?? 14;

        $prepDate = (clone $eventDate)->modify("-{$prepDays} days");
        $launchDate = (clone $eventDate)->modify('-1 day');
        $followUpDate = (clone $eventDate)->modify('+3 days');

        $notes = [];
        if ($prepDays >= 21) {
            $notes[] = 'Begin teaser content and build anticipation 3 weeks out.';
            $notes[] = 'Send initial email announcement 2 weeks before.';
            $notes[] = 'Ramp up social media posting frequency 1 week before.';
        } elseif ($prepDays >= 14) {
            $notes[] = 'Start social media teasers 2 weeks before the event.';
            $notes[] = 'Send first email blast 1 week before.';
            $notes[] = 'Prepare all creative assets by ' . (clone $eventDate)->modify('-3 days')->format('M j') . '.';
        } else {
            $notes[] = 'Quick-turn campaign: focus on social media and email.';
            $notes[] = 'Schedule all posts in advance for maximum impact.';
        }
        $notes[] = 'Launch primary campaign content on ' . $launchDate->format('M j') . '.';
        $notes[] = 'Monitor engagement and respond to comments in real-time on ' . $eventDate->format('M j') . '.';
        $notes[] = 'Send follow-up/recap content by ' . $followUpDate->format('M j') . '.';

        return [
            'prep_date'    => $prepDate->format('Y-m-d'),
            'launch_date'  => $launchDate->format('Y-m-d'),
            'followup_date'=> $followUpDate->format('Y-m-d'),
            'notes'        => implode("\n", $notes),
        ];
    }
}
