<?php
/**
 * Knowledge base for the Phase 8 help chatbot.
 *
 * Pure content — no logic. Returned via foodmarket_chatbot_knowledge().
 *
 * Entry shape:
 *   id         (string)   unique slug — used for logging + dedupe
 *   keywords   (string[]) lowercased substrings; scored +1 per unique hit.
 *                         Keep TOPIC-specific (skip generic words like 'how','what').
 *   patterns   (string[]) regex (with delimiters); scored +3 per match — use these
 *                         for question shapes, not keywords.
 *   contexts   (string[]) page contexts that boost score (+2); 'any' = any page.
 *                         Context only sweetens — never wins alone.
 *   answer     (string)   markup-safe HTML reply (omit if intent is set)
 *   intent     (string)   handler name (without 'foodmarket_chatbot_intent_' prefix)
 *   follow_ups ({label, query}[])  chips rendered under the reply
 *   sources    ({title, url}[])    related links rendered below the reply
 */
defined( 'ABSPATH' ) || exit;

function foodmarket_chatbot_knowledge() {
	$shop_url     = get_permalink( wc_get_page_id( 'shop' ) );
	$cart_url     = wc_get_cart_url();
	$checkout_url = wc_get_checkout_url();
	$account_url  = get_permalink( wc_get_page_id( 'myaccount' ) );
	$dashboard_url = home_url( '/dashboard/' );
	$store_list_url = home_url( '/store-listing/' );
	$register_url  = home_url( '/my-account/' );  // WC register form lives here
	// Resolve legal pages by slug (with the seed post IDs as fallback) so links
	// stay correct on production, where post IDs differ. See foodmarket_legal_page_url().
	$privacy_url   = get_privacy_policy_url() ?: foodmarket_legal_page_url( 'privacy-policy', 3 );
	$refunds_url   = foodmarket_legal_page_url( 'refund_returns', 10 );
	$terms_url     = foodmarket_legal_page_url( 'terms-and-conditions', 42 );
	$vendor_agreement_url = foodmarket_legal_page_url( 'vendor-agreement', 43 );

	return [
		// ─────────────────────────────────────────────────────────────
		// Shopper basics (10)
		// ─────────────────────────────────────────────────────────────
		[
			'id'       => 'how-it-works',
			'keywords' => [ 'work', 'about', 'rescue', 'explain', 'marketplace' ],
			'patterns' => [
				'/how\s+does\s+(it|this|smart|the\s+site)/i',
				'/what\s+is\s+(this|smart\s*food)/i',
				'/tell\s+me\s+about/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p><strong>Smart Food Rescue</strong> is a marketplace where local vendors sell food that\'s close to its expiry date at a steep discount. You browse deals, pay online or in cash on pickup, and collect from the vendor.</p><p>It\'s good for your wallet and stops good food from going in the bin.</p>',
			'follow_ups' => [
				[ 'label' => 'What does near-expiry mean?',  'query' => 'what does near expiry mean' ],
				[ 'label' => 'How do I pay?',                 'query' => 'how do i pay' ],
				[ 'label' => 'Show me what expires today',    'query' => 'what expires today' ],
			],
		],
		[
			'id'       => 'near-expiry-meaning',
			'keywords' => [ 'near expiry', 'past expiry', 'expired', 'still good', 'before' ],
			'patterns' => [
				'/what\s+(does|do\s+you\s+mean\s+by)\s+near.expiry/i',
				'/is\s+(it|the\s+food|this)\s+(already\s+)?(expired|past)/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>"Near-expiry" means the product is within a few days of its best-before or use-by date — but <strong>never past it</strong>. Vendors must remove anything that\'s already expired, and we don\'t list it.</p>',
			'follow_ups' => [
				[ 'label' => 'Is near-expiry food safe?',     'query' => 'is near expiry food safe' ],
				[ 'label' => 'What do urgency colors mean?',  'query' => 'what do urgency colors mean' ],
			],
		],
		[
			'id'       => 'urgency-levels',
			'keywords' => [ 'urgency', 'colour', 'color', 'badge', 'red', 'orange', 'green', 'critical', 'soon', 'expir' ],
			'patterns' => [
				'/what\s+do\s+(the\s+)?(urgency|color|colour|badge)/i',
				'/what\s+does\s+(red|orange|green|critical|soon|normal)/i',
				'/how\s+(soon|long\s+until|near)/i',
			],
			'contexts' => [ 'shop', 'product', 'home', 'any' ],
			'answer'   => '<p>Each product carries a coloured urgency badge based on days until expiry:</p><ul><li><strong style="color:#D6443D">Critical</strong> — 1 or 2 days left (red, pulsing)</li><li><strong style="color:#E8843D">Soon</strong> — 3 to 5 days left (orange)</li><li><strong style="color:#004F37">Normal</strong> — 6+ days left (green)</li></ul><p>Use the urgency filter chips on the shop page to narrow by level.</p>',
			'follow_ups' => [
				[ 'label' => 'Show me what expires today',  'query' => 'what expires today' ],
				[ 'label' => 'How do I filter by urgency?', 'query' => 'how do i filter by urgency' ],
			],
			'sources'  => [
				[ 'title' => 'Shop — filter by urgency', 'url' => $shop_url ],
			],
		],
		[
			'id'       => 'reading-product-card',
			'keywords' => [ 'product card', 'product tile', 'thumbnail' ],
			'patterns' => [
				'/what.{0,15}(card|tile)\s+(show|display|mean)/i',
				'/how\s+do\s+i\s+read/i',
			],
			'contexts' => [ 'shop', 'home', 'any' ],
			'answer'   => '<p>From top to bottom, each product card shows: vendor name → product title → struck-out original price + current sale price → expiry pill (e.g. "Expires in 3 days"). The yellow <strong>-X%</strong> chip in the corner is the discount off the regular price.</p>',
			'follow_ups' => [
				[ 'label' => 'What does the -X% chip mean?', 'query' => 'what does the discount chip mean' ],
				[ 'label' => 'What do urgency colors mean?',  'query' => 'what do urgency colors mean' ],
			],
		],
		[
			'id'       => 'discount-chip',
			'keywords' => [ 'percent', 'discount', 'chip', 'yellow', 'sticker', 'tag' ],
			'patterns' => [
				'/what\s+(is|does)\s+the\s+(yellow|discount|percent|%)/i',
				'/what.{0,10}-?\d+%/i',
			],
			'contexts' => [ 'shop', 'product', 'home', 'any' ],
			'answer'   => '<p>The yellow chip in the corner of each product (like <strong>-40%</strong>) shows the percentage off the regular price. So a €10 product at -40% sells for €6.</p>',
			'follow_ups' => [
				[ 'label' => 'Show me the cheapest deals', 'query' => 'show me the cheapest deals' ],
			],
		],
		[
			'id'       => 'filter-by-urgency',
			'keywords' => [ 'filter', 'narrow', 'sort', 'chip' ],
			'patterns' => [
				'/(how|where)\s+(do\s+i|can\s+i)\s+filter/i',
				'/how\s+do\s+i\s+(narrow|sort)/i',
			],
			'contexts' => [ 'shop', 'home', 'any' ],
			'answer'   => '<p>The shop page has four chips at the top: <strong>All / Critical / Soon / Normal</strong>. Click any chip to filter the grid by urgency level. Pair with the sort dropdown to sort by price or expiry.</p>',
			'follow_ups' => [
				[ 'label' => 'What do urgency colors mean?', 'query' => 'what do urgency colors mean' ],
			],
			'sources'  => [
				[ 'title' => 'Shop', 'url' => $shop_url ],
			],
		],
		[
			'id'       => 'find-near-me',
			'keywords' => [ 'near me', 'my city', 'athens', 'thessaloniki', 'location', 'area' ],
			'patterns' => [
				'/(near|in|around)\s+(me|my\s+area|my\s+city)/i',
				'/in\s+(athens|thessaloniki)/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Every vendor lists their city on their store page. To find deals near you, browse the vendor list and pick one in your city. We don\'t yet have a postcode-based filter — that\'s on the roadmap.</p>',
			'follow_ups' => [
				[ 'label' => 'Who are the vendors?', 'query' => 'who are the vendors' ],
			],
			'sources'  => [
				[ 'title' => 'Vendor list', 'url' => $store_list_url ],
			],
		],
		[
			'id'       => 'countdown-timer',
			'keywords' => [ 'countdown', 'timer', 'clock', 'how long' ],
			'patterns' => [
				'/(what|how).{0,15}countdown/i',
				'/(what|how).{0,15}timer/i',
			],
			'contexts' => [ 'product', 'any' ],
			'answer'   => '<p>The countdown on each product page ticks down to <strong>11:59 PM (23:59)</strong> local time on the product\'s expiry date. So a product expiring today shows hours-and-minutes remaining; one expiring next week shows days too.</p>',
			'follow_ups' => [
				[ 'label' => 'What does near-expiry mean?', 'query' => 'what does near expiry mean' ],
			],
		],
		[
			'id'       => 'categories',
			'keywords' => [ 'category', 'categorie', 'bakery', 'prepared meal', 'pantry', 'kind of food', 'type of food' ],
			'patterns' => [
				'/what\s+(categor|kind|type)/i',
				'/what.{0,15}food.{0,15}(sell|stock)/i',
			],
			'contexts' => [ 'shop', 'home', 'any' ],
			'answer'   => '<p>Products fall into three categories:</p><ul><li><strong>Bakery</strong> — bread, pastries, baked goods</li><li><strong>Prepared Meals</strong> — ready-to-eat dishes, salads, wraps</li><li><strong>Pantry</strong> — jars, dry goods, longer-shelf-life items</li></ul><p>Browse a category from the shop page or vendor store pages.</p>',
			'follow_ups' => [
				[ 'label' => 'Show me what expires today', 'query' => 'what expires today' ],
			],
		],

		// ─────────────────────────────────────────────────────────────
		// Checkout & pickup (6)
		// ─────────────────────────────────────────────────────────────
		[
			'id'       => 'payment-methods',
			'keywords' => [ 'pay', 'payment', 'method', 'credit', 'debit', 'stripe' ],
			'patterns' => [
				'/how\s+(do|can)\s+i\s+pay/i',
				'/payment\s+method/i',
				'/can\s+i\s+pay\s+with/i',
			],
			'contexts' => [ 'cart', 'checkout', 'product', 'any' ],
			'answer'   => '<p>Two options at checkout:</p><ul><li><strong>Credit / debit card</strong> — processed securely by Stripe. Your card details never touch our servers.</li><li><strong>Cash on pickup</strong> — pay the vendor in person when you collect.</li></ul>',
			'follow_ups' => [
				[ 'label' => 'Is my card secure?',  'query' => 'is my card secure' ],
				[ 'label' => 'How does pickup work?', 'query' => 'how does pickup work' ],
			],
		],
		[
			'id'       => 'card-security',
			'keywords' => [ 'secure', 'security', 'card data', 'pci', 'safe to pay', 'fraud' ],
			'patterns' => [
				'/is\s+(my\s+card|payment|the\s+checkout).{0,15}(safe|secure)/i',
				'/(do|will)\s+you\s+(store|keep|save)\s+my\s+card/i',
			],
			'contexts' => [ 'cart', 'checkout', 'any' ],
			'answer'   => '<p>Yes. Card payments go directly to <strong>Stripe</strong>, a PCI-DSS certified payment processor used by millions of businesses. Your full card number and CVC never reach our servers — we only see the last four digits.</p>',
			'follow_ups' => [
				[ 'label' => 'What payment methods are there?', 'query' => 'what payment methods do you accept' ],
			],
		],
		[
			'id'       => 'pickup-how',
			'keywords' => [ 'pickup', 'pick up', 'collect', 'collection', 'delivery' ],
			'patterns' => [
				'/(how|where)\s+(do|does).{0,10}(pickup|pick\s*up|collect)/i',
				'/do\s+you\s+deliver/i',
				'/where\s+do\s+i\s+collect/i',
			],
			'contexts' => [ 'cart', 'checkout', 'product', 'account', 'any' ],
			'answer'   => '<p>Smart Food Rescue is pickup-only. Each vendor sets their pickup location and hours — these appear on the vendor store page and on your order confirmation. There is no platform-side delivery (yet).</p>',
			'follow_ups' => [
				[ 'label' => 'How do I track an order?', 'query' => 'how do i track my order' ],
				[ 'label' => 'How do I cancel?',         'query' => 'how do i cancel my order' ],
			],
		],
		[
			'id'       => 'order-statuses',
			'keywords' => [ 'status', 'processing', 'completed', 'pending', 'on hold' ],
			'patterns' => [
				'/what\s+does\s+(processing|completed|pending|on\s+hold)/i',
				'/what.{0,15}order\s+status/i',
			],
			'contexts' => [ 'account', 'any' ],
			'answer'   => '<p>Order statuses you\'ll see:</p><ul><li><strong>Processing</strong> — you\'ve paid; the vendor is preparing your order.</li><li><strong>Completed</strong> — you\'ve picked it up; the vendor\'s earning is unlocked.</li><li><strong>On hold</strong> — payment hasn\'t cleared yet.</li><li><strong>Cancelled</strong> — either you or the vendor cancelled.</li></ul>',
			'follow_ups' => [
				[ 'label' => 'How do I track an order?', 'query' => 'how do i track my order' ],
			],
		],
		[
			'id'       => 'track-orders',
			'keywords' => [ 'track', 'my orders', 'order history', 'where is my order' ],
			'patterns' => [
				'/(how|where).{0,15}track\s+(my\s+)?order/i',
				'/where\s+(is|are)\s+my\s+order/i',
			],
			'contexts' => [ 'account', 'any' ],
			'answer'   => '<p>Go to <a href="' . esc_url( $account_url ) . '">My Account → Orders</a>. Every order you\'ve placed appears there with current status, pickup details, and a link back to the vendor.</p>',
			'follow_ups' => [
				[ 'label' => 'What do order statuses mean?', 'query' => 'what do order statuses mean' ],
			],
			'sources'  => [
				[ 'title' => 'My Account', 'url' => $account_url ],
			],
		],
		[
			'id'       => 'cancel-order',
			'keywords' => [ 'cancel', 'cancellation', 'undo', 'remove order' ],
			'patterns' => [
				'/(how|can\s+i).{0,15}cancel/i',
				'/want\s+to\s+cancel/i',
			],
			'contexts' => [ 'account', 'cart', 'checkout', 'any' ],
			'answer'   => '<p>If the order is still <strong>Processing</strong> and you haven\'t picked it up, email <a href="mailto:smartfoodsrescue@gmail.com">smartfoodsrescue@gmail.com</a> with your order number — we\'ll cancel and refund. After pickup, refunds follow the <a href="' . esc_url( $refunds_url ) . '">Refunds policy</a>.</p>',
			'follow_ups' => [
				[ 'label' => 'How do refunds work?', 'query' => 'how do refunds work' ],
			],
		],

		// ─────────────────────────────────────────────────────────────
		// Refunds / safety (4)
		// ─────────────────────────────────────────────────────────────
		[
			'id'       => 'refund-window',
			'keywords' => [ 'refund', 'return', 'money back', 'wrong order' ],
			'patterns' => [
				'/can\s+i\s+(get\s+a\s+)?refund/i',
				'/how\s+(do|to)\s+(i\s+)?(get|request)\s+a?\s*refund/i',
				'/get\s+my\s+money\s+back/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Because we sell near-expiry food, the refund window is <strong>24 hours from pickup</strong>. Email <a href="mailto:smartfoodsrescue@gmail.com">smartfoodsrescue@gmail.com</a> with your order number and a photo if possible — most issues are resolved within 2–3 business days.</p>',
			'follow_ups' => [
				[ 'label' => 'My food was spoiled — what now?', 'query' => 'my food was spoiled' ],
				[ 'label' => 'Read the full Refunds policy',    'query' => 'show me the refunds page' ],
			],
			'sources'  => [
				[ 'title' => 'Refunds and Returns Policy', 'url' => $refunds_url ],
			],
		],
		[
			'id'       => 'food-spoiled',
			'keywords' => [ 'spoiled', 'rotten', 'mouldy', 'mold', 'bad food', 'sick' ],
			'patterns' => [
				'/food\s+(is|was|arrived).{0,15}(spoil|bad|rot|mould|mold)/i',
				'/(got|feel)\s+sick/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Sorry to hear that. Within <strong>24 hours of pickup</strong>, email <a href="mailto:smartfoodsrescue@gmail.com">smartfoodsrescue@gmail.com</a> with: your order number, a photo of the product, and a short description. Most refund requests are processed in 2–3 business days, paid back to your original payment method within 5–10 days.</p><p>If you feel unwell, see a doctor first — we\'ll handle the refund whenever you can.</p>',
			'follow_ups' => [
				[ 'label' => 'Refund window details', 'query' => 'how do refunds work' ],
			],
			'sources'  => [
				[ 'title' => 'Refunds and Returns Policy', 'url' => $refunds_url ],
			],
		],
		[
			'id'       => 'allergens',
			'keywords' => [ 'allergen', 'allergy', 'allergic', 'gluten', 'dairy', 'nuts', 'lactose', 'vegan', 'vegetarian' ],
			'patterns' => [
				'/(am\s+i|is\s+this)\s+allerg/i',
				'/does\s+it\s+contain/i',
				'/(gluten|dairy|nut|lactose)\s*-?\s*(free)?/i',
			],
			'contexts' => [ 'product', 'any' ],
			'answer'   => '<p>Every product description should list ingredients and allergens. <strong>Vendors are responsible for this information</strong> — if it\'s missing or unclear on a product page, contact the vendor directly via their store page before ordering. The platform can\'t guarantee allergen accuracy.</p>',
			'follow_ups' => [
				[ 'label' => 'Is near-expiry food safe?', 'query' => 'is near expiry food safe' ],
			],
		],
		[
			'id'       => 'safety',
			'keywords' => [ 'safe to eat', 'safe', 'risky', 'dangerous', 'food poisoning' ],
			'patterns' => [
				'/is\s+(it|near.expiry|the\s+food|this).{0,15}(safe|ok|fine|risky)/i',
				'/will\s+i\s+get\s+sick/i',
			],
			'contexts' => [ 'product', 'shop', 'any' ],
			'answer'   => '<p>Yes — products are sold <strong>before</strong> their expiry date by licensed food businesses that follow the same HACCP / food safety rules as a regular shop. "Best before" dates aren\'t hard cutoffs; many products are perfectly fine for days after. Store the product correctly once you pick it up (refrigerate chilled items promptly) and you\'re good.</p>',
			'follow_ups' => [
				[ 'label' => 'What does near-expiry mean?', 'query' => 'what does near expiry mean' ],
				[ 'label' => 'What if it does arrive spoiled?', 'query' => 'my food was spoiled' ],
			],
		],

		// ─────────────────────────────────────────────────────────────
		// Vendor onboarding (8)
		// ─────────────────────────────────────────────────────────────
		[
			'id'       => 'vendor-register',
			'keywords' => [ 'become a vendor', 'become vendor', 'sell', 'register vendor', 'sign up vendor', 'apply' ],
			'patterns' => [
				'/(how|how\s+do\s+i)\s+(become|sign\s+up|apply|register).{0,15}(vendor|seller)/i',
				'/how\s+do\s+i\s+sell/i',
				'/i\s+want\s+to\s+sell/i',
			],
			'contexts' => [ 'home', 'any' ],
			'answer'   => '<p>Go to the <a href="' . esc_url( $register_url ) . '">register page</a> and pick "Become a vendor". You\'ll fill in your shop name, city, food category, and basic contact info. New vendors can start listing right away — products go through a quick admin review before going live.</p>',
			'follow_ups' => [
				[ 'label' => 'What does the city + category do?', 'query' => 'why do you ask for city and food category' ],
				[ 'label' => 'How much is the commission?',        'query' => 'what is the commission' ],
				[ 'label' => 'Read the Vendor Agreement',          'query' => 'show me the vendor agreement' ],
			],
			'sources'  => [
				[ 'title' => 'Register', 'url' => $register_url ],
			],
		],
		[
			'id'       => 'city-category-fields',
			'keywords' => [ 'city field', 'food category field', 'why city', 'why category', 'registration field' ],
			'patterns' => [
				'/why\s+(do\s+you\s+)?(ask|need).{0,15}(city|food\s+category)/i',
				'/what.{0,15}(city|food\s+category).{0,15}for/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p><strong>City</strong> appears on your vendor store page so customers can find vendors near them.</p><p><strong>Food category</strong> (Bakery / Prepared Meals / Pantry) is your shop\'s default — products you add will default to it unless you pick another. You can change it later in your vendor profile.</p>',
			'follow_ups' => [
				[ 'label' => 'How do I register as a vendor?', 'query' => 'how do i become a vendor' ],
			],
		],
		[
			'id'       => 'products-pending-review',
			'keywords' => [ 'pending review', 'pending', 'approved', 'live', 'when will my product' ],
			'patterns' => [
				'/(when|why)\s+(will\s+)?(my\s+)?product.{0,15}(live|approved|public|visible)/i',
				'/product\s+(is\s+)?pending/i',
			],
			'contexts' => [ 'dashboard', 'any' ],
			'answer'   => '<p>New products go to <strong>Pending Review</strong> by default — an admin checks them within a business day. Once approved, they appear in the shop. This is a moderation gate, not a quality judgement; it\'s mainly to catch typos and obvious mistakes early.</p>',
			'follow_ups' => [
				[ 'label' => 'How do I add a product?', 'query' => 'how do i add a product' ],
			],
		],
		[
			'id'       => 'commission',
			'keywords' => [ 'commission', 'cut', 'fee', 'platform fee', 'split', 'take' ],
			'patterns' => [
				'/(what|how\s+much).{0,15}(commission|cut|take|fee)/i',
				'/your\s+(cut|fee|share)/i',
			],
			'contexts' => [ 'dashboard', 'any' ],
			'answer'   => '<p>The platform keeps <strong>10%</strong> of each order. The vendor receives the remaining <strong>90%</strong>. Stripe processing fees (~1.4% + €0.25 per EU card) come out of our 10%, not yours.</p>',
			'follow_ups' => [
				[ 'label' => 'How does payout work?',   'query' => 'how do i get paid' ],
				[ 'label' => 'Read the Vendor Agreement', 'query' => 'show me the vendor agreement' ],
			],
			'sources'  => [
				[ 'title' => 'Vendor Agreement', 'url' => $vendor_agreement_url ],
			],
		],
		[
			'id'       => 'add-product',
			'keywords' => [ 'add product', 'list product', 'create product', 'upload product', 'new product' ],
			'patterns' => [
				'/(how|how\s+do\s+i)\s+(add|list|create|upload)\s+(a\s+)?(product|item|listing)/i',
			],
			'contexts' => [ 'dashboard', 'any' ],
			'answer'   => '<p>From your Vendor Dashboard, go to <strong>Products → Add new</strong>. Fill in the title, an expiry date, a regular price, and a discount %. The sale price auto-calculates as you type (e.g. €10 at 30% off = €7.00). Add a photo and a short description, then submit for review.</p>',
			'follow_ups' => [
				[ 'label' => 'When will my product go live?', 'query' => 'when will my product be live' ],
				[ 'label' => 'How is the urgency badge set?', 'query' => 'how is the urgency badge calculated' ],
			],
			'sources'  => [
				[ 'title' => 'Vendor Dashboard', 'url' => $dashboard_url ],
			],
		],
		[
			'id'       => 'expiry-drives-badge',
			'keywords' => [ 'badge calculate', 'urgency calculated', 'urgency determined', 'how is urgency' ],
			'patterns' => [
				'/(how|why).{0,15}(badge|urgency).{0,15}(calculat|determined|set|chosen)/i',
				'/how\s+do\s+you\s+(set|decide).{0,15}urgency/i',
			],
			'contexts' => [ 'dashboard', 'product', 'any' ],
			'answer'   => '<p>The urgency badge is derived <strong>automatically</strong> from the expiry date you enter when creating the product. The system calculates days between today and the expiry date and picks Critical (1-2 days), Soon (3-5 days), or Normal (6+ days). You don\'t set the badge directly.</p>',
			'follow_ups' => [
				[ 'label' => 'What do urgency colors mean?', 'query' => 'what do urgency colors mean' ],
			],
		],
		[
			'id'       => 'payout-flow',
			'keywords' => [ 'payout', 'withdraw', 'get paid', 'when paid', 'paypal', 'bank transfer' ],
			'patterns' => [
				'/(how|when).{0,15}(get\s+paid|payout|withdraw)/i',
				'/withdraw\s+my\s+(earning|money|balance)/i',
			],
			'contexts' => [ 'dashboard', 'any' ],
			'answer'   => '<p>Your earnings appear in <strong>Vendor Dashboard → Withdraw</strong> once each order is marked Completed (i.e. the customer has picked up). When your balance reaches the <strong>€10 minimum</strong>, click <em>Request Withdraw</em>, pick PayPal or Bank Transfer, and submit. An admin reviews and approves within 5 business days; payout is sent to the account you configured.</p>',
			'follow_ups' => [
				[ 'label' => 'What\'s the commission?',  'query' => 'what is the commission' ],
				[ 'label' => 'Where is the dashboard?',  'query' => 'where is the vendor dashboard' ],
			],
		],
		[
			'id'       => 'vendor-agreement',
			'keywords' => [ 'vendor agreement', 'vendor rules', 'vendor contract', 'seller agreement', 'seller terms' ],
			'patterns' => [
				'/vendor\s+(agreement|terms|contract|rules)/i',
				'/seller\s+(agreement|terms)/i',
			],
			'contexts' => [ 'dashboard', 'any' ],
			'answer'   => '<p>The full Vendor Agreement covers commission, payouts, food safety responsibilities, and the rules for listing products. Read it here: <a href="' . esc_url( $vendor_agreement_url ) . '">Vendor Agreement</a>.</p>',
			'follow_ups' => [
				[ 'label' => 'How much is the commission?', 'query' => 'what is the commission' ],
			],
			'sources'  => [
				[ 'title' => 'Vendor Agreement', 'url' => $vendor_agreement_url ],
			],
		],

		// ─────────────────────────────────────────────────────────────
		// Navigation (5)
		// ─────────────────────────────────────────────────────────────
		[
			'id'       => 'nav-shop',
			'keywords' => [ 'shop', 'browse', 'deals', 'where is the shop' ],
			'patterns' => [
				'/where\s+(is|can\s+i\s+find)\s+the\s+shop/i',
				'/(how|where).{0,10}browse/i',
				'/take\s+me\s+to\s+the\s+shop/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Top navigation → <strong>Shop</strong>, or go directly: <a href="' . esc_url( $shop_url ) . '">' . esc_html( $shop_url ) . '</a>. From the shop page you can filter by urgency and sort by price or expiry.</p>',
			'follow_ups' => [
				[ 'label' => 'How do I filter by urgency?', 'query' => 'how do i filter by urgency' ],
			],
			'sources'  => [
				[ 'title' => 'Shop', 'url' => $shop_url ],
			],
		],
		[
			'id'       => 'nav-my-account',
			'keywords' => [ 'my account', 'profile', 'login', 'log in', 'log out', 'sign in' ],
			'patterns' => [
				'/(where|how).{0,10}(my\s+account|log\s*in|log\s*out|sign\s*in)/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Click the person icon in the top-right header to log in or open your account. Direct link: <a href="' . esc_url( $account_url ) . '">My Account</a>. From there you can see past orders, edit your profile, and (if you\'re a vendor) jump to the vendor dashboard.</p>',
			'sources'  => [
				[ 'title' => 'My Account', 'url' => $account_url ],
			],
		],
		[
			'id'       => 'nav-vendor-dashboard',
			'keywords' => [ 'vendor dashboard', 'seller dashboard', 'dashboard' ],
			'patterns' => [
				'/(where|how).{0,15}(vendor|seller)\s+dashboard/i',
				'/where\s+is\s+my\s+dashboard/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Go to <a href="' . esc_url( $dashboard_url ) . '">' . esc_url( $dashboard_url ) . '</a> (you need to be logged in as a vendor). From there you can manage products, view orders, see earnings, and request withdrawals.</p>',
			'follow_ups' => [
				[ 'label' => 'How do I add a product?',  'query' => 'how do i add a product' ],
				[ 'label' => 'How do I request payout?', 'query' => 'how do i get paid' ],
			],
			'sources'  => [
				[ 'title' => 'Vendor Dashboard', 'url' => $dashboard_url ],
			],
		],
		[
			'id'       => 'nav-browse-vendors',
			'keywords' => [ 'vendor list', 'all vendors', 'all stores', 'store list', 'list of shops' ],
			'patterns' => [
				'/(show|list|see).{0,10}(all\s+)?(vendor|store|shop)/i',
				'/who\s+(sell|the\s+vendor)/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>See every active vendor here: <a href="' . esc_url( $store_list_url ) . '">' . esc_url( $store_list_url ) . '</a>. Each store has its own page with the vendor\'s products, city, and category.</p>',
			'follow_ups' => [
				[ 'label' => 'Who are the vendors? (live)', 'query' => 'who are the vendors' ],
			],
			'sources'  => [
				[ 'title' => 'Vendor list', 'url' => $store_list_url ],
			],
		],
		[
			'id'       => 'nav-cart-checkout',
			'keywords' => [ 'cart', 'basket', 'checkout', 'where is my cart' ],
			'patterns' => [
				'/(where|how).{0,10}(cart|basket|checkout)/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Cart icon in the top-right header shows how many items you\'ve added. <a href="' . esc_url( $cart_url ) . '">Cart</a> · <a href="' . esc_url( $checkout_url ) . '">Checkout</a>.</p>',
			'sources'  => [
				[ 'title' => 'Cart',     'url' => $cart_url ],
				[ 'title' => 'Checkout', 'url' => $checkout_url ],
			],
		],

		// ─────────────────────────────────────────────────────────────
		// Site / legal (3)
		// ─────────────────────────────────────────────────────────────
		[
			'id'       => 'privacy',
			'keywords' => [ 'privacy', 'gdpr', 'personal data', 'data collection' ],
			'patterns' => [
				'/privacy\s+policy/i',
				'/how\s+do\s+you\s+(use|handle|store)\s+my\s+data/i',
				'/what.{0,10}data\s+(do\s+you\s+)?collect/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Read our full <a href="' . esc_url( $privacy_url ) . '">Privacy Policy</a>. Short version: we collect only what\'s needed to process orders and run the marketplace; payment data is handled by Stripe (never stored on our servers); you can request access, correction, or deletion at any time.</p>',
			'sources'  => [
				[ 'title' => 'Privacy Policy', 'url' => $privacy_url ],
			],
		],
		[
			'id'       => 'terms',
			'keywords' => [ 'terms', 'conditions', 't&c', 'tos', 'terms of service' ],
			'patterns' => [
				'/terms\s+(and\s+)?conditions/i',
				'/terms\s+of\s+service/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Read our <a href="' . esc_url( $terms_url ) . '">Terms &amp; Conditions</a>. Covers what you\'re agreeing to when you order, food safety responsibility (vendor\'s, not the platform\'s), refund rules, and liability limits.</p>',
			'sources'  => [
				[ 'title' => 'Terms & Conditions', 'url' => $terms_url ],
			],
		],
		[
			'id'       => 'contact',
			'keywords' => [ 'contact', 'email', 'reach', 'help', 'support', 'speak to someone' ],
			'patterns' => [
				'/(how|where).{0,10}(contact|reach|email)/i',
				'/contact\s+(you|us|admin|support)/i',
			],
			'contexts' => [ 'any' ],
			'answer'   => '<p>Email <a href="mailto:smartfoodsrescue@gmail.com">smartfoodsrescue@gmail.com</a> for anything not covered here — refunds, account issues, vendor questions, or just feedback.</p>',
		],

		// ─────────────────────────────────────────────────────────────
		// Live-data intents (3)
		// ─────────────────────────────────────────────────────────────
		[
			'id'       => 'expiring-today',
			'keywords' => [ 'expir today', 'today', 'urgent', 'last chance', 'about to expire' ],
			'patterns' => [
				'/(what|which|show).{0,15}expir(e|ing|es)?\s+today/i',
				'/expir(es|ing)?\s+today/i',
				'/last\s+chance/i',
			],
			'contexts' => [ 'shop', 'home', 'any' ],
			'intent'   => 'expiring_today',
			'follow_ups' => [
				[ 'label' => 'Show me the cheapest deals', 'query' => 'show me the cheapest deals' ],
			],
		],
		[
			'id'       => 'cheapest-deals',
			'keywords' => [ 'cheap', 'cheapest', 'lowest price', 'best deal', 'discount most', 'biggest discount' ],
			'patterns' => [
				'/(show|what|find).{0,15}cheap/i',
				'/(lowest|best)\s+price/i',
				'/biggest\s+(discount|deal)/i',
			],
			'contexts' => [ 'shop', 'home', 'any' ],
			'intent'   => 'cheapest_now',
			'follow_ups' => [
				[ 'label' => 'What expires today?', 'query' => 'what expires today' ],
			],
		],
		[
			'id'       => 'list-vendors',
			'keywords' => [ 'who are the vendor', 'which vendor', 'list vendor', 'all vendor', 'vendor list', 'who sell' ],
			'patterns' => [
				'/who\s+(are\s+)?(the\s+)?vendor/i',
				'/which\s+vendor/i',
				'/list\s+(all\s+)?vendor/i',
			],
			'contexts' => [ 'any' ],
			'intent'   => 'list_vendors',
			'follow_ups' => [
				[ 'label' => 'Browse the vendor list page', 'query' => 'show me all vendors' ],
			],
		],
	];
}
