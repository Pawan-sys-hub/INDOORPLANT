<?php

namespace App\Services;

use App\Models\AiChatLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * GreenNest AI layer.
 *
 * Every feature works in two modes:
 *  - "llm":     an OpenAI-compatible model (Groq / Gemini / Ollama …) grounded with the live catalog (RAG)
 *  - "offline": deterministic retrieval + a built-in plant-care knowledge base (no API key, zero cost)
 */
class PlantAssistant
{
    /** Plants generally listed as non-toxic to cats & dogs (ASPCA). Matched against product names. */
    public const PET_SAFE = ['spider plant', 'areca', 'bamboo palm', 'parlor palm', 'boston fern', 'calathea',
        'haworthia', 'echeveria', "bird's nest", 'birds nest', 'air plant', 'tillandsia', 'money tree', 'peperomia'];

    /** NASA Clean Air Study & commonly cited air-purifiers. */
    public const AIR_PURIFIERS = ['snake', 'pothos', 'money plant', 'spider', 'peace lily', 'areca', 'bamboo palm',
        'rubber', 'dracaena', 'english ivy', 'boston fern', 'aglaonema', 'chinese evergreen', 'zz', 'aloe', 'parlor palm'];

    private const STOPWORDS = ['the', 'and', 'for', 'with', 'that', 'this', 'what', 'which', 'have', 'need', 'want',
        'plant', 'plants', 'can', 'you', 'your', 'are', 'how', 'does', 'give', 'show', 'some', 'any', 'best', 'good',
        'please', 'would', 'like', 'about', 'should', 'there', 'them', 'they', 'their', 'from', 'will', 'get', 'buy',
        'my', 'me', 'is', 'it', 'its', 'a', 'an', 'in', 'on', 'of', 'to', 'do', 'i', 'im', 'also', 'one', 'more'];

    public function __construct(private AiClient $ai)
    {
    }

    public function aiEnabled(): bool
    {
        return $this->ai->enabled();
    }

    /* ------------------------------------------------------------------ *
     |  Store knowledge (editable by admin in Settings → AI Assistant)
     * ------------------------------------------------------------------ */

    public static function defaultStoreInfo(): string
    {
        return <<<TXT
GreenNest is an online indoor-plant shop based in Kathmandu, Nepal.
- Delivery: free delivery inside Kathmandu Valley (Kathmandu, Lalitpur, Bhaktapur), usually within 1–3 days. We currently do not ship outside the valley.
- Payment: eSewa (online) or Cash on Delivery.
- Orders: customers can track orders in "My Orders". Unpaid orders that have not shipped can be cancelled there; failed eSewa payments can be retried or switched to Cash on Delivery.
- Plants arriving damaged: contact us within 3 days of delivery with a photo and we will help with a replacement.
- Every plant comes in a nursery pot with care instructions.
TXT;
    }

    public function storeInfo(): string
    {
        return Setting::get('ai_store_info', self::defaultStoreInfo());
    }

    /* ------------------------------------------------------------------ *
     |  Catalog retrieval (the "R" in RAG)
     * ------------------------------------------------------------------ */

    private ?Collection $catalogCache = null;

    private function catalog(): Collection
    {
        return $this->catalogCache ??= Product::active()->with('category')->get();
    }

    private function tokens(string $text): array
    {
        $words = preg_split('/[^a-z0-9\']+/', Str::lower($text), -1, PREG_SPLIT_NO_EMPTY);
        return array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) >= 3 && !in_array($w, self::STOPWORDS, true))));
    }

    public static function isPetSafe(Product $p): bool
    {
        $name = Str::lower($p->name);
        foreach (self::PET_SAFE as $k) {
            if (str_contains($name, $k)) {
                return true;
            }
        }
        return false;
    }

    public static function isAirPurifier(Product $p): bool
    {
        if (($p->category->slug ?? '') === 'air-purifying') {
            return true;
        }
        $name = Str::lower($p->name);
        foreach (self::AIR_PURIFIERS as $k) {
            if (str_contains($name, $k)) {
                return true;
            }
        }
        return false;
    }

    /** Products explicitly named in the text (e.g. "snake plant", "monstera"). */
    public function mentionedProducts(string $text): Collection
    {
        $t = Str::lower($text);
        return $this->catalog()->filter(function (Product $p) use ($t) {
            $main = Str::lower(trim(preg_replace('/\(.*?\)/', '', $p->name)));
            if (str_contains($t, $main)) {
                return true;
            }
            // Also match the name in brackets, e.g. "Sansevieria", "Golden Pothos"
            if (preg_match('/\((.*?)\)/', $p->name, $m)) {
                $alt = Str::lower(trim(preg_replace('/set of \d+|small,?/i', '', $m[1])));
                return mb_strlen($alt) > 3 && str_contains($t, $alt);
            }
            return false;
        })->values();
    }

    /** Rank catalog products for a free-text request. */
    public function retrieve(string $text, int $limit = 4): Collection
    {
        $t      = Str::lower($text);
        $tokens = $this->tokens($text);
        $budget = preg_match('/(?:under|below|less than|within|max|budget)\s*(?:rs\.?|npr)?\s*(\d{2,6})/', $t, $m) ? (int) $m[1] : null;

        $has = fn (string $pattern) => (bool) preg_match($pattern, $t);
        $wantLow      = $has('/low light|dark|no window|little light|shade|office|bathroom|north/');
        $wantBright   = $has('/bright|sunny|sun|window ?sill|balcony/');
        $wantEasy     = $has('/beginner|easy|forget|busy|lazy|hard to kill|low.?maintenance|first plant|travel|student|no time/');
        $wantAir      = $has('/air|purif|clean|oxygen|bedroom|toxin|pollution/');
        $wantFlower   = $has('/flower|bloom|colou?r|pink|red|for (her|my )?(mom|mother|wife|girlfriend|her)\b/');
        $wantHanging  = $has('/hang|trail|shelf|shelves|cascad/');
        $wantBig      = $has('/big|large|tall|statement|floor|living room|corner/');
        $wantSmall    = $has('/small|desk|table|tiny|mini|succulent|cact/');
        $wantPetSafe  = $has('/\bpets?\b|\bcats?\b|\bdogs?\b|puppy|kitten|toxic|safe for (kids|children)/');
        $wantGift     = $has('/gift|present|birthday|anniversary/');

        $scored = $this->catalog()->map(function (Product $p) use ($t, $tokens, $budget, $wantLow, $wantBright, $wantEasy, $wantAir, $wantFlower, $wantHanging, $wantBig, $wantSmall, $wantPetSafe, $wantGift) {
            $score = 0;
            $name  = Str::lower($p->name);
            $cat   = Str::lower($p->category->name ?? '');
            $desc  = Str::lower((string) $p->description);
            $light = Str::lower((string) $p->light);
            $diff  = Str::lower((string) $p->difficulty);
            $slug  = $p->category->slug ?? '';

            foreach ($tokens as $tok) {
                if (str_contains($name, $tok)) $score += 6;
                if (str_contains($cat, $tok))  $score += 2;
                if (str_contains($desc, $tok)) $score += 1;
            }
            if ($wantLow)     $score += str_contains($light, 'low') ? 4 : -2;
            if ($wantBright)  $score += str_contains($light, 'bright') ? 3 : 0;
            if ($wantEasy)    $score += str_contains($diff, 'very easy') ? 5 : (str_contains($diff, 'easy') ? 3 : -2);
            if ($wantAir)     $score += self::isAirPurifier($p) ? 4 : 0;
            if ($wantFlower)  $score += $slug === 'flowering' ? 5 : 0;
            if ($wantHanging) $score += $slug === 'trailing-hanging' || str_contains($name, 'string of') ? 5 : 0;
            if ($wantBig)     $score += $slug === 'large-foliage' || str_contains($name, 'palm') ? 5 : 0;
            if ($wantSmall)   $score += $slug === 'succulent' ? 4 : 0;
            if ($wantPetSafe) $score += self::isPetSafe($p) ? 6 : -8;
            if ($wantGift)    $score += $p->is_featured ? 2 : 0;
            if ($budget !== null) $score += $p->effective_price <= $budget ? 3 : -10;
            if (!$p->isInStock()) $score -= 3;

            return ['product' => $p, 'score' => $score];
        });

        return $scored->filter(fn ($r) => $r['score'] > 0)
            ->sortByDesc(fn ($r) => $r['score'] * 1000 + ($r['product']->is_featured ? 1 : 0))
            ->take($limit)->pluck('product')->values();
    }

    /* ------------------------------------------------------------------ *
     |  1) Chat assistant
     * ------------------------------------------------------------------ */

    /**
     * @param array<int, array{role:string, content:string}> $history
     * @return array{reply:string, products:array, source:string}
     */
    public function chat(string $message, array $history = [], ?User $user = null, ?string $productSlug = null): array
    {
        $message   = Str::limit(trim($message), 1000, '');
        $mentioned = $this->mentionedProducts($message);
        $retrieved = $mentioned->merge($this->retrieve($message, 5))->unique('id')->take(6);
        $pageProduct = $productSlug ? $this->catalog()->firstWhere('slug', $productSlug) : null;

        $reply = null;
        $source = 'offline';

        if ($this->ai->enabled()) {
            $messages = [['role' => 'system', 'content' => $this->chatSystemPrompt($user, $retrieved, $pageProduct)]];
            foreach (array_slice($history, -8) as $h) {
                if (in_array($h['role'] ?? '', ['user', 'assistant'], true) && is_string($h['content'] ?? null)) {
                    $messages[] = ['role' => $h['role'], 'content' => Str::limit($h['content'], 1200, '')];
                }
            }
            $messages[] = ['role' => 'user', 'content' => $message];
            $reply = $this->ai->chat($messages, ['temperature' => 0.6, 'max_tokens' => 600]);
            if ($reply !== null) {
                $source = 'llm';
            }
        }

        if ($reply === null) {
            [$reply, $retrieved] = $this->offlineChat($message, $user, $retrieved, $pageProduct);
        }

        // Product cards: offline answers return their own ordered list; for LLM answers, show plants the reply mentions
        $cards = ($source === 'offline' && $retrieved->isNotEmpty()) ? $retrieved : $this->mentionedProducts($reply);

        $this->log($user, 'chat', $message, $reply, $source);

        return [
            'reply'    => $reply,
            'products' => $cards->take(4)->map(fn (Product $p) => $this->card($p))->values()->all(),
            'source'   => $source,
        ];
    }

    private function chatSystemPrompt(?User $user, Collection $retrieved, ?Product $pageProduct): string
    {
        $catalog = $this->catalog()->map(fn (Product $p) => '- ' . $p->name . ' | Rs. ' . number_format($p->effective_price)
            . ' | ' . ($p->category->name ?? '') . ' | light: ' . ($p->light ?: '-') . ' | water: ' . ($p->water ?: '-')
            . ' | ' . ($p->difficulty ?: '-') . (self::isPetSafe($p) ? ' | pet-safe' : '')
            . ($p->isInStock() ? '' : ' | OUT OF STOCK') . ' | ' . route('products.show', $p->slug))->implode("\n");

        $details = $retrieved->map(fn (Product $p) => $p->toAiContext())->implode("\n");

        $orders = 'The user is not logged in. If they ask about an order, ask them to log in and open "My Orders".';
        if ($user) {
            $recent = Order::where('user_id', $user->id)->with('items')->latest()->take(5)->get();
            $orders = "Logged-in customer: {$user->name}.\n" . ($recent->isEmpty() ? 'They have no orders yet.' :
                "Their recent orders:\n" . $recent->map(fn ($o) => "- {$o->order_number} | placed {$o->created_at->format('M d, Y')} | status: {$o->order_status} | payment: {$o->payment_method}/{$o->payment_status} | Rs. " . number_format($o->total_amount)
                    . ' | items: ' . $o->items->map(fn ($i) => "{$i->quantity}× {$i->product_name}")->implode(', ')
                    . ' | ' . route('profile.order-detail', $o))->implode("\n"));
        }

        $page = $pageProduct ? "\nThe customer is currently viewing: {$pageProduct->name}. \"this plant\" refers to it.\n" . $pageProduct->toAiContext() : '';

        return <<<PROMPT
You are "Leafy", the friendly plant expert and shopping assistant for GreenNest, an indoor-plant shop in Kathmandu, Nepal.

RULES
- Be warm, practical and concise (usually under 150 words). Use short paragraphs or bullet points.
- Answer plant-care questions with specific, accurate advice (light, watering, soil, humidity, pests, Nepal's climate where relevant).
- Only recommend plants from the CATALOG below. Never invent products, prices, discounts or policies.
- When you mention a catalog plant, link it in markdown: [Plant Name](url). Prices are in Nepali Rupees (Rs.).
- If a plant is out of stock, say so and suggest a similar in-stock alternative.
- For order questions use only the ORDER DATA below. Never make up order details.
- If asked about something unrelated to plants or this shop, politely steer back.
- If unsure, say so and suggest contacting the GreenNest team.

STORE INFO
{$this->storeInfo()}

ORDER DATA
{$orders}
{$page}

CATALOG (name | price | category | light | water | difficulty | url)
{$catalog}

MOST RELEVANT TO THIS QUESTION
{$details}
PROMPT;
    }

    /** Rule-based answers used when no LLM is configured or the API fails. */
    private function offlineChat(string $message, ?User $user, Collection $retrieved, ?Product $pageProduct): array
    {
        $t = Str::lower($message);
        $has = fn (string $p) => (bool) preg_match($p, $t);
        $mentioned = $this->mentionedProducts($message);
        $focus = $mentioned->first() ?? (preg_match('/\b(this|it)\b/', $t) ? $pageProduct : null);

        // Greeting
        if ($has('/^\s*(hi|hello|hey|namaste|namaskar|good (morning|evening|afternoon))\b/') && mb_strlen($t) < 40) {
            return ["Namaste! 🌿 I'm **Leafy**, GreenNest's plant assistant. I can:\n- recommend plants for your space (e.g. *\"easy plant for a dark bedroom\"*)\n- answer care questions (*\"why are my leaves turning yellow?\"*)\n- check your orders, delivery and payment info\n\nWhat can I help you with?", collect()];
        }

        // Orders
        if ($has('/\border|track|where is my|delivered yet|gn-[a-z0-9]{4,}/')) {
            if (!$user) {
                return ["Please [log in](" . route('login') . ") and I can check your orders for you. You can also see every order under **My Orders** once logged in.", collect()];
            }
            $q = Order::where('user_id', $user->id)->latest();
            if (preg_match('/gn-[a-z0-9]{4,}/', $t, $m)) {
                $q->where('order_number', strtoupper($m[0]));
            }
            $orders = $q->take(3)->get();
            if ($orders->isEmpty()) {
                return ["I couldn't find any matching orders on your account. Browse the [shop](" . route('products.index') . ") to place your first one! 🌱", collect()];
            }
            $lines = $orders->map(fn ($o) => "- **[{$o->order_number}](" . route('profile.order-detail', $o) . ")** — {$o->created_at->format('M d')}: status **{$o->order_status}**, payment {$o->payment_status} (" . strtoupper($o->payment_method) . "), Rs. " . number_format($o->total_amount))->implode("\n");
            return ["Here are your latest orders:\n{$lines}\n\nDelivery inside Kathmandu Valley usually takes 1–3 days after processing.", collect()];
        }

        // Store policies
        if ($has('/deliver|shipping|ship\b|how long|outside (the )?valley|pokhara|chitwan/')) {
            return ["🚚 **Delivery:** free inside Kathmandu Valley (Kathmandu, Lalitpur, Bhaktapur), usually within **1–3 days**. We don't ship outside the valley yet.", collect()];
        }
        if ($has('/pay|esewa|cash on delivery|\bcod\b|khalti|card/')) {
            return ["💳 **Payment:** you can pay online with **eSewa** or choose **Cash on Delivery** at checkout. If an eSewa payment fails, open the order in *My Orders* to retry or switch to Cash on Delivery.", collect()];
        }
        if ($has('/return|refund|damaged|broken|dead on arrival|replace/')) {
            return ["If a plant arrives damaged, contact us within **3 days** of delivery with a photo and we'll help with a replacement. Unpaid orders that haven't shipped can be cancelled from *My Orders*.", collect()];
        }
        if ($has('/discount|coupon|offer|sale|promo/')) {
            $pct = (int) Setting::get('store_discount_percent', 0);
            $sale = $this->catalog()->filter(fn ($p) => $p->is_on_sale)->take(4)->values();
            $txt = $pct > 0 ? "🎉 Right now there's a **{$pct}% store-wide discount**, applied automatically at checkout." : 'There is no store-wide discount running right now.';
            if ($sale->isNotEmpty()) {
                $txt .= "\n\nPlants currently on sale:\n" . $sale->map(fn ($p) => "- [{$p->name}](" . route('products.show', $p->slug) . ") — Rs. " . number_format($p->effective_price))->implode("\n");
            }
            return [$txt, $sale];
        }

        // Explicit recommendation requests ("suggest an easy plant for a dark bedroom")
        $wantsReco = $has('/recommend|suggest|which (plant|one)|what plant|looking for|best .*for|good .*for|need (a|some)|want (a|some)|gift|ideas?\b|options?\b|under (rs\.? ?)?\d|budget|cheap|plants? for (a|my|the)\b|something (big|small|easy|green|for)|^(an? )?(easy|small|big|large|tall|low.?light|hanging|pet.?safe|flowering)\b/');
        if ($wantsReco && $retrieved->isNotEmpty() && !$focus) {
            return $this->recommendationReply($retrieved);
        }

        // Pet question about a specific plant ("is it safe for my cat?")
        if ($focus && $has('/\bpets?\b|\bcats?\b|\bdogs?\b|toxic|poison|safe/')) {
            $safe = self::isPetSafe($focus);
            $alts = $safe ? collect() : $this->catalog()->filter(fn ($p) => self::isPetSafe($p) && $p->isInStock())->take(3)->values();
            $txt = $safe
                ? "🐾 Good news: the **[{$focus->name}](" . route('products.show', $focus->slug) . ")** is generally considered **non-toxic to cats and dogs** (ASPCA). Still, discourage pets from chewing any plant."
                : "⚠️ The **[{$focus->name}](" . route('products.show', $focus->slug) . ")** is **not considered pet-safe**. It can irritate the mouth and stomach of cats and dogs if chewed. Place it out of reach, or choose a pet-friendly alternative:\n"
                    . $alts->map(fn ($p) => "- [{$p->name}](" . route('products.show', $p->slug) . ") — Rs. " . number_format($p->effective_price))->implode("\n");
            return [$txt, collect([$focus])->merge($alts)];
        }

        // Care questions
        $care = $this->careAnswer($t);
        if ($care !== null) {
            if ($focus) {
                $care .= "\n\n**For your {$focus->name}:** light *{$focus->light}*, water *{$focus->water}*, difficulty *{$focus->difficulty}*.";
            }
            $cards = $focus ? collect([$focus]) : ($has('/pet|cat|dog|toxic/') ? $retrieved : collect());
            return [$care, $cards];
        }

        // Question about a specific plant
        if ($focus) {
            $p = $focus;
            $txt = "**[{$p->name}](" . route('products.show', $p->slug) . ")** — Rs. " . number_format($p->effective_price) . ($p->isInStock() ? " · ✅ in stock" : " · ❌ out of stock") . "\n"
                . "- ☀️ Light: {$p->light}\n- 💧 Water: {$p->water}\n- 🌱 Difficulty: {$p->difficulty}\n"
                . '- 🐾 Pets: ' . (self::isPetSafe($p) ? 'generally considered non-toxic to cats & dogs' : 'keep away from pets that chew leaves (may be toxic)') . "\n"
                . ($p->description ? "\n{$p->description}" : '');
            return [$txt, collect([$p])];
        }

        // Recommendations
        if ($retrieved->isNotEmpty()) {
            return $this->recommendationReply($retrieved);
        }

        $featured = $this->catalog()->where('is_featured', true)->take(4)->values();
        return ["I'm not sure I understood that. I can help with **plant recommendations**, **care problems** (yellow leaves, pests, watering…), **orders**, **delivery** and **payment**. Here are some customer favourites meanwhile:\n"
            . $featured->map(fn ($p) => "- [{$p->name}](" . route('products.show', $p->slug) . ')')->implode("\n"), $featured];
    }

    private function recommendationReply(Collection $products): array
    {
        $lines = $products->take(4)->map(fn ($p) => "- **[{$p->name}](" . route('products.show', $p->slug) . ")** — Rs. " . number_format($p->effective_price)
            . " · {$p->light} light · {$p->difficulty}" . (self::isPetSafe($p) ? ' · 🐾 pet-safe' : '') . ($p->isInStock() ? '' : ' · *out of stock*'))->implode("\n");
        return ["Here are plants that match what you're looking for:\n{$lines}\n\nWant a more personalised pick? Try the [AI Plant Finder](" . route('ai.finder') . ").", $products];
    }

    private function careAnswer(string $t): ?string
    {
        $kb = [
            '/yellow/' => "🟡 **Yellow leaves** are most often caused by **overwatering**. Check the soil: if it's wet 2–3 cm down, wait before watering again and make sure the pot drains. Other causes: too little light (move closer to a window), natural ageing of the lowest leaves, or a lack of nutrients (feed monthly in spring/summer).",
            '/brown (tip|edge)|crispy|dry (tip|edge)/' => "🟤 **Brown, crispy tips** usually mean **low humidity** or **inconsistent watering**. Water thoroughly when the top few cm are dry, group plants together or use a pebble tray, and keep them away from heaters and AC vents. Trim brown tips with clean scissors — they won't turn green again.",
            '/droop|wilt|limp|sad/' => "😔 **Drooping** can be thirst *or* drowning. Dry, light soil → water deeply. Soggy soil → stop watering, check roots for rot (mushy, dark, smelly) and repot into fresh, well-draining mix if needed. Sudden temperature changes can also cause drooping.",
            '/overwater|root rot|mushy|soggy|smell/' => "💧 **Overwatering / root rot:** remove the plant, trim any black, mushy roots, and repot into fresh, dry, well-draining mix in a pot with drainage holes. Water only when the top 2–3 cm of soil is dry. Most indoor plants die from too much water, not too little!",
            '/how (often|much).*water|watering|when.*water/' => "💧 **Watering rule of thumb:** push your finger 2–3 cm into the soil — water only when it's dry, then water thoroughly until it drains out. Succulents and snake/ZZ plants: let the soil dry completely (every 2–3 weeks). Ferns, calatheas and peace lilies: keep lightly moist. Water less in Kathmandu's winter months.",
            '/pest|bug|insect|mealy|spider mite|aphid|gnat|white (fuzz|cotton|spots)|web/' => "🐛 **Pests:** isolate the plant first. Wipe mealybugs/aphids off with a cotton bud dipped in rubbing alcohol, then spray leaves (tops and undersides) with **neem oil** or mild soapy water every 5–7 days for 3 weeks. **Spider mites** (fine webs) love dry air — shower the leaves and raise humidity. **Fungus gnats** mean the soil is staying too wet — let it dry out.",
            '/light|sun|window|dark/' => "☀️ **Light guide:** *Low light* (a few metres from a window): snake plant, ZZ, pothos, aglaonema. *Bright indirect* (near a window but out of direct rays): monstera, fiddle leaf fig, rubber plant, calathea. *Direct sun*: succulents, cacti, jade. Pale, stretched (leggy) growth means it wants more light; scorched patches mean too much direct sun.",
            '/fertili[sz]|feed|nutrient|manure|compost/' => "🌱 **Feeding:** use a balanced liquid fertiliser at half strength once a month during the growing season (spring–summer). Don't feed in winter or right after repotting. Vermicompost (easily found in Kathmandu) mixed into the topsoil works well too.",
            '/repot|pot size|bigger pot|soil|potting mix/' => "🪴 **Repotting:** do it in spring when roots circle the pot or poke out the drainage holes. Go up just **one pot size (2–5 cm wider)**, with drainage holes. Mix: 2 parts potting soil, 1 part cocopeat, 1 part perlite/sand (extra sand for succulents). Water lightly and keep out of direct sun for a week.",
            '/humid|mist|dry air/' => "💨 **Humidity:** tropical plants (calathea, ferns, anthurium) like 50%+. Group plants together, use a pebble tray with water, or place them in a bright bathroom. Misting helps only briefly. Kathmandu's dry winter season is when humidity matters most.",
            '/leggy|stretch|tall and thin/' => "📏 **Leggy growth** means the plant is reaching for light. Move it somewhere brighter, rotate it weekly, and pinch or prune the stems just above a leaf node to encourage bushier growth. Cuttings from pothos, money plant and philodendron root easily in water!",
            '/propagat|cutting|grow (a )?new/' => "✂️ **Propagation:** cut a 10–15 cm stem just below a node (the bump where leaves grow), remove the lowest leaves and put it in water or moist soil. Pothos, money plant, philodendron, spider plant babies and succulent leaves are the easiest. Roots appear in 2–4 weeks.",
            '/winter|cold|temperature|summer|heat|monsoon/' => "🌡️ **Seasons in Kathmandu:** most houseplants like 15–28 °C. In winter keep them away from cold windows at night and water less. During monsoon, watch for overwatering and fungus — make sure pots drain well. In hot pre-monsoon months, shift sun-sensitive plants away from strong afternoon light.",
            '/pet|cat|dog|toxic|poison/' => "🐾 **Pet-safe picks:** spider plant, areca palm, bamboo palm, parlor palm, Boston fern, calathea, haworthia, echeveria, bird's nest fern and air plants are generally non-toxic to cats and dogs (ASPCA). Pothos, snake plant, peace lily, ZZ, monstera, aloe and jade can upset pets if chewed.",
        ];
        foreach ($kb as $pattern => $answer) {
            if (preg_match($pattern, $t)) {
                return $answer;
            }
        }
        return null;
    }

    /* ------------------------------------------------------------------ *
     |  2) AI Plant Finder (quiz → ranked matches)
     * ------------------------------------------------------------------ */

    public const FINDER_QUESTIONS = [
        'light' => ['How much light does the spot get?', [
            'low' => ['🌑', 'Low light', 'Far from windows, north-facing, office'],
            'medium' => ['🌤️', 'Medium / indirect', 'Bright room, no direct sun on the plant'],
            'bright' => ['☀️', 'Bright / some sun', 'Next to a sunny window or balcony door'],
        ]],
        'care' => ['How often will you water?', [
            'minimal' => ['🏖️', 'I forget a lot', 'Every 2–3 weeks at best'],
            'moderate' => ['🗓️', 'About weekly', 'I can keep a routine'],
            'attentive' => ['🧑‍🌾', 'I love plant care', 'Checking often is fun'],
        ]],
        'space' => ['Where will it live?', [
            'desk' => ['🖥️', 'Desk or shelf', 'Small & compact'],
            'floor' => ['🛋️', 'Floor / corner', 'A big statement plant'],
            'hanging' => ['🪴', 'Hanging / trailing', 'Shelves, baskets, high spots'],
            'any' => ['✨', 'Anywhere', 'Surprise me'],
        ]],
        'goal' => ['What matters most?', [
            'air' => ['🌬️', 'Cleaner air', 'Air-purifying plants'],
            'flowers' => ['🌸', 'Flowers & colour', 'Blooms or colourful leaves'],
            'easy' => ['😌', 'Hard to kill', 'Low stress, high survival'],
            'looks' => ['📸', 'Wow factor', 'Interior-design favourites'],
        ]],
        'pets' => ['Pets or small kids at home?', [
            'yes' => ['🐾', 'Yes', 'Only show pet-safe plants first'],
            'no' => ['🙅', 'No', 'Any plant is fine'],
        ]],
    ];

    private function lightLevels(?string $light): array
    {
        $l = Str::lower((string) $light);
        $order = ['low', 'medium', 'bright'];
        $found = [];
        if (str_contains($l, 'low')) $found[] = 0;
        if (str_contains($l, 'medium') || str_contains($l, 'indirect') || str_contains($l, 'partial')) $found[] = 1;
        if (str_contains($l, 'bright') && !str_contains($l, 'indirect')) $found[] = 2;
        if (str_contains($l, 'bright indirect')) $found[] = 1;
        if (!$found) return ['medium'];
        // "Low to Bright" style ranges cover everything in between
        return array_slice($order, min($found), max($found) - min($found) + 1);
    }

    /** @return array{matches: array, summary: ?string, source: string} */
    public function findPlants(array $a, ?User $user = null): array
    {
        $budget = isset($a['budget']) && is_numeric($a['budget']) && $a['budget'] > 0 ? (float) $a['budget'] : null;

        $results = $this->catalog()->filter(fn ($p) => $p->isInStock())->map(function (Product $p) use ($a, $budget) {
            $score = 0; $max = 0; $why = []; $warn = [];
            $diff  = Str::lower((string) $p->difficulty);
            $water = Str::lower((string) $p->water);
            $slug  = $p->category->slug ?? '';
            $name  = Str::lower($p->name);

            // Light (most important)
            $max += 35;
            $levels = $this->lightLevels($p->light);
            if (in_array($a['light'], $levels, true)) { $score += 35; $why[] = "Happy in {$a['light']} light ({$p->light})"; }
            elseif ($a['light'] === 'bright' && in_array('medium', $levels, true)) { $score += 15; }
            elseif ($a['light'] === 'medium' && $levels) { $score += 12; }
            else { $warn[] = "Prefers {$p->light} light"; }

            // Watering / care
            $max += 25;
            $lowWater = str_contains($water, 'month') || str_contains($water, 'bi-weekly') || str_contains($water, '2-3');
            $easy = str_contains($diff, 'easy');
            if ($a['care'] === 'minimal') {
                if ($lowWater && $easy) { $score += 25; $why[] = "Only needs water {$p->water}"; }
                elseif ($easy) { $score += 14; }
                else { $warn[] = "Needs regular care ({$p->water})"; }
            } elseif ($a['care'] === 'moderate') {
                $score += str_contains($diff, 'hard') ? 10 : 25;
                if (str_contains($water, 'weekly') && !$lowWater) $why[] = 'Fits a weekly watering routine';
            } else {
                $score += 20 + (str_contains($diff, 'medium') || str_contains($diff, 'hard') ? 5 : 0);
                if (!$easy) $why[] = 'Rewarding for an attentive plant parent';
            }

            // Space
            $max += 20;
            $isFloor = $slug === 'large-foliage' || str_contains($name, 'palm');
            $isHanging = $slug === 'trailing-hanging' || str_contains($name, 'string of') || str_contains($name, 'pothos') || str_contains($name, 'ivy');
            $isDesk = $slug === 'succulent' || (!$isFloor && $p->effective_price < 700);
            $fits = match ($a['space']) { 'floor' => $isFloor, 'hanging' => $isHanging, 'desk' => $isDesk, default => true };
            if ($fits) { $score += 20; if ($a['space'] !== 'any') $why[] = match ($a['space']) { 'floor' => 'Great floor/statement size', 'hanging' => 'Lovely trailing habit', default => 'Compact enough for a desk or shelf' }; }

            // Goal
            $max += 20;
            $goalHit = match ($a['goal']) {
                'air' => self::isAirPurifier($p),
                'flowers' => $slug === 'flowering' || str_contains($name, 'croton') || str_contains($name, 'kalanchoe') || str_contains($name, 'anthurium'),
                'easy' => str_contains($diff, 'very easy') || ($easy && $lowWater),
                'looks' => $p->is_featured || $isFloor,
                default => false,
            };
            if ($goalHit) { $score += 20; $why[] = match ($a['goal']) { 'air' => 'Known air-purifier', 'flowers' => 'Adds colour & blooms', 'easy' => 'Very hard to kill', default => 'A real eye-catcher' }; }

            // Pets (hard-ish filter)
            if (($a['pets'] ?? 'no') === 'yes') {
                if (self::isPetSafe($p)) { $score += 10; $why[] = 'Pet-safe 🐾'; }
                else { $score -= 40; $warn[] = 'Not pet-safe'; }
                $max += 10;
            }

            if ($budget !== null && $p->effective_price > $budget) { $score -= 30; $warn[] = 'Above your budget'; }

            return [
                'product' => $p,
                'match'   => max(0, min(100, (int) round($score / $max * 100))),
                'why'     => array_slice($why, 0, 3),
                'warn'    => array_slice($warn, 0, 2),
            ];
        })->sortByDesc('match')->take(6)->values();

        $summary = null; $source = 'offline';
        if ($this->ai->enabled() && $results->isNotEmpty()) {
            $prefs = collect($a)->map(fn ($v, $k) => "{$k}: {$v}")->implode(', ');
            $top = $results->take(3)->map(fn ($r) => $r['product']->name . " ({$r['match']}% match; " . implode('; ', $r['why']) . ')')->implode("\n");
            $summary = $this->ai->chat([
                ['role' => 'system', 'content' => 'You are Leafy, a friendly plant expert for GreenNest (Kathmandu). Write 2–3 short sentences, second person, no lists, no markdown headings. Explain why the top pick suits this person and one quick care tip. Only mention the plants given.'],
                ['role' => 'user', 'content' => "Customer preferences: {$prefs}\nTop matches:\n{$top}"],
            ], ['max_tokens' => 220, 'temperature' => 0.7]);
            if ($summary) $source = 'llm';
        }
        if (!$summary && $results->isNotEmpty()) {
            $best = $results[0];
            $summary = "Your best match is the **{$best['product']->name}** ({$best['match']}% match): " . Str::lower(implode(', ', $best['why'] ?: ['a solid all-rounder'])) . '. '
                . "Water it {$best['product']->water} and give it {$best['product']->light} light, and it will thrive.";
        }

        $this->log($user, 'finder', json_encode($a), $summary, $source);

        return [
            'matches' => $results->map(fn ($r) => ['card' => $this->card($r['product']), 'match' => $r['match'], 'why' => $r['why'], 'warn' => $r['warn']])->all(),
            'summary' => $summary,
            'source'  => $source,
        ];
    }

    /* ------------------------------------------------------------------ *
     |  3) Plant Doctor (symptoms + optional photo → diagnosis)
     * ------------------------------------------------------------------ */

    private const DOCTOR_RULES = [
        ['/yellow/', 'Overwatering', 'Soil staying wet suffocates roots; leaves yellow from the bottom up.',
            ['Let the top 3 cm of soil dry before watering', 'Make sure the pot has drainage holes and empty the saucer', 'Remove fully yellow leaves'],
            ['Water by checking the soil, not by calendar', 'Use a chunky, well-draining mix']],
        ['/brown (tip|edge)|crisp|dry (tip|edge)/', 'Low humidity / underwatering', 'Leaf tips dry out when air is dry or watering is irregular.',
            ['Water thoroughly when the top few cm are dry', 'Raise humidity with a pebble tray or by grouping plants', 'Trim brown tips with clean scissors'],
            ['Keep away from heaters and AC vents', 'Use filtered or rested tap water for sensitive plants']],
        ['/mushy|rot|black (stem|root)|smell|soggy/', 'Root rot', 'A fungal problem caused by waterlogged soil.',
            ['Unpot and cut away black, mushy roots with sterile scissors', 'Repot into fresh dry mix in a clean pot with drainage', 'Water lightly only after a week'],
            ['Never let pots sit in water', 'Reduce watering in winter and monsoon']],
        ['/web|spider mite|tiny dots|speckl|stippl/', 'Spider mites', 'Tiny mites that thrive in dry air, leaving fine webs and speckled leaves.',
            ['Isolate the plant', 'Shower the leaves (especially undersides)', 'Spray neem oil every 5–7 days for 3 weeks'],
            ['Keep humidity up', 'Inspect new plants before placing them with others']],
        ['/white (fuzz|cotton|cottony)|mealy|sticky/', 'Mealybugs / scale', 'Sap-sucking insects that leave white fluff or sticky residue.',
            ['Dab insects with a cotton bud dipped in rubbing alcohol', 'Spray with neem oil or insecticidal soap weekly', 'Wipe sticky residue off leaves'],
            ['Check leaf joints regularly', 'Quarantine new plants for 2 weeks']],
        ['/gnat|small fl(y|ies)|flies/', 'Fungus gnats', 'Small flies that breed in constantly moist topsoil.',
            ['Let the soil dry out more between waterings', 'Use yellow sticky traps', 'Top the soil with 1 cm of sand'],
            ['Bottom-water occasionally', 'Avoid soggy, peat-heavy mixes']],
        ['/droop|wilt|limp|curl/', 'Water stress', 'Drooping or curling usually means too little or too much water, or a temperature shock.',
            ['Feel the soil: water deeply if dry, let it dry if soggy', 'Move away from cold drafts or hot sun', 'Give it a few days to recover'],
            ['Keep a consistent watering routine']],
        ['/spot|blotch|patch|lesion|ring/', 'Leaf spot (fungal/bacterial)', 'Brown/black spots, often with yellow halos, caused by wet leaves and poor airflow.',
            ['Remove affected leaves', 'Water the soil, not the leaves', 'Improve airflow; apply a copper fungicide if spreading'],
            ['Water in the morning', 'Don\'t crowd plants']],
        ['/leggy|stretch|pale|small new leaves|faded/', 'Not enough light', 'Plants stretch and lose colour when reaching for light.',
            ['Move to a brighter spot (bright indirect light)', 'Rotate weekly', 'Prune leggy stems to encourage bushiness'],
            ['Match plants to the light you have']],
        ['/scorch|burn|bleach|white patch|sunburn/', 'Sunburn', 'Direct harsh sun bleaches or burns leaves.',
            ['Move out of direct afternoon sun', 'Trim badly damaged leaves', 'Acclimatise gradually to brighter light'],
            ['Use a sheer curtain on sunny windows']],
        ['/drop|falling|shed/', 'Leaf drop from stress', 'Sudden changes in light, temperature or watering make plants shed leaves.',
            ['Keep it in one stable spot', 'Check for drafts', 'Water consistently and be patient'],
            ['Avoid moving plants often']],
    ];

    /** @return array{diagnosis: array, source: string} */
    public function diagnose(string $plant, string $symptoms, ?string $imageDataUrl = null, ?User $user = null): array
    {
        $symptoms = Str::limit(trim($symptoms), 1500, '');
        $plant = Str::limit(trim($plant), 100, '');

        if ($this->ai->enabled()) {
            $system = 'You are an expert plant pathologist helping indoor-plant owners in Kathmandu, Nepal. '
                . 'Diagnose the problem and respond ONLY with a JSON object: '
                . '{"summary": string (1-2 sentences), "issues": [{"name": string, "confidence": integer 0-100, "why": string}] (1-3 items, most likely first), '
                . '"treatment": [string] (3-5 concrete steps), "prevention": [string] (2-3 tips), "urgency": "low"|"medium"|"high"}. '
                . 'If the photo is not a plant or there is not enough information, say so in summary and give general checks.';
            $prompt = "Plant: " . ($plant ?: 'unknown') . "\nSymptoms described by the owner: " . ($symptoms ?: '(none, see photo)');

            $data = $imageDataUrl
                ? $this->ai->vision($system, $prompt, $imageDataUrl)
                : $this->ai->json([['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $prompt]], ['max_tokens' => 800]);

            if ($data && !empty($data['summary'])) {
                $diag = [
                    'summary'    => (string) $data['summary'],
                    'issues'     => collect($data['issues'] ?? [])->take(3)->map(fn ($i) => [
                        'name' => (string) ($i['name'] ?? 'Unknown'), 'confidence' => (int) ($i['confidence'] ?? 50), 'why' => (string) ($i['why'] ?? ''),
                    ])->all(),
                    'treatment'  => array_map('strval', array_slice($data['treatment'] ?? [], 0, 6)),
                    'prevention' => array_map('strval', array_slice($data['prevention'] ?? [], 0, 4)),
                    'urgency'    => in_array($data['urgency'] ?? '', ['low', 'medium', 'high'], true) ? $data['urgency'] : 'medium',
                    'photo_used' => (bool) $imageDataUrl,
                ];
                $this->log($user, 'doctor', $prompt, $diag['summary'], 'llm');
                return ['diagnosis' => $diag, 'source' => 'llm'];
            }
        }

        // Offline rules
        $t = Str::lower($symptoms);
        $hits = collect(self::DOCTOR_RULES)->filter(fn ($r) => preg_match($r[0], $t))->values();

        if ($hits->isEmpty()) {
            $diag = [
                'summary' => $symptoms === ''
                    ? 'Please describe what you see (e.g. "yellow lower leaves, soil always wet") so I can diagnose it.' . ($imageDataUrl ? ' Photo analysis needs the AI model to be enabled by the store.' : '')
                    : "I couldn't match those symptoms exactly. Run through these general health checks — most problems come from water or light.",
                'issues' => [],
                'treatment' => ['Check soil moisture 3 cm deep — water only if dry', 'Check the drainage hole is not blocked', 'Look under leaves for insects or webs', 'Make sure it gets the light it needs'],
                'prevention' => ['Water by feel, not by schedule', 'Inspect leaves weekly'],
                'urgency' => 'low',
                'photo_used' => false,
            ];
        } else {
            $first = $hits->first();
            $diag = [
                'summary' => "This looks most like **{$first[1]}**. {$first[2]}",
                'issues' => $hits->take(3)->values()->map(fn ($r, $i) => ['name' => $r[1], 'confidence' => max(35, 80 - $i * 20), 'why' => $r[2]])->all(),
                'treatment' => array_values(array_unique(array_merge(...$hits->take(2)->pluck(3)->all()))),
                'prevention' => array_values(array_unique(array_merge(...$hits->take(2)->pluck(4)->all()))),
                'urgency' => preg_match('/rot|mushy|black|smell/', $t) ? 'high' : (preg_match('/pest|mite|mealy|web/', $t) ? 'medium' : 'low'),
                'photo_used' => false,
            ];
        }

        $this->log($user, 'doctor', "{$plant}: {$symptoms}", $diag['summary'], 'offline');
        return ['diagnosis' => $diag, 'source' => 'offline'];
    }

    /* ------------------------------------------------------------------ *
     |  4) Admin: product description writer
     * ------------------------------------------------------------------ */

    public function describeProduct(array $d, ?User $user = null): array
    {
        $name = trim($d['name'] ?? '');
        $facts = collect(['category' => $d['category'] ?? null, 'light' => $d['light'] ?? null, 'water' => $d['water'] ?? null, 'difficulty' => $d['difficulty'] ?? null])
            ->filter()->map(fn ($v, $k) => "{$k}: {$v}")->implode(', ');

        $text = $this->ai->chat([
            ['role' => 'system', 'content' => 'You write product descriptions for GreenNest, an indoor-plant shop in Kathmandu. Write 2–3 sentences (45–70 words): what makes the plant special, where it looks best at home, and one benefit. Warm, clear, no hype words like "amazing", no emojis, no markdown, no price.'],
            ['role' => 'user', 'content' => "Plant: {$name}\n{$facts}"],
        ], ['max_tokens' => 200, 'temperature' => 0.8]);

        $source = 'llm';
        if (!$text) {
            $source = 'offline';
            $diff = Str::lower($d['difficulty'] ?? 'easy');
            $light = Str::lower($d['light'] ?? 'bright indirect');
            $water = Str::lower($d['water'] ?? 'weekly');
            $text = "The {$name} brings fresh, living green to any room. It grows best in {$light} light and needs watering {$water}, "
                . 'making it ' . (preg_match('/^[aeiou]/', $diff) ? 'an' : 'a') . " {$diff}-care choice " . (str_contains($diff, 'easy') ? 'that suits beginners and busy plant lovers alike.' : 'for plant lovers who enjoy a little extra attention.')
                . ' Delivered healthy and ready to display, it makes a thoughtful gift too.';
        }

        $this->log($user, 'description', $name, $text, $source);
        return ['description' => trim($text, " \"\n"), 'source' => $source];
    }

    /* ------------------------------------------------------------------ */

    public function card(Product $p): array
    {
        return [
            'id'       => $p->id,
            'name'     => $p->name,
            'url'      => route('products.show', $p->slug),
            'image'    => $p->image_url,
            'price'    => 'Rs. ' . number_format($p->effective_price),
            'old'      => $p->is_on_sale ? 'Rs. ' . number_format($p->price) : null,
            'light'    => $p->light,
            'water'    => $p->water,
            'difficulty' => $p->difficulty,
            'in_stock' => $p->isInStock(),
            'pet_safe' => self::isPetSafe($p),
        ];
    }

    private function log(?User $user, string $feature, string $prompt, ?string $response, string $source): void
    {
        try {
            AiChatLog::create([
                'user_id' => $user?->id, 'feature' => $feature, 'source' => $source,
                'prompt' => Str::limit($prompt, 2000, ''), 'response' => $response ? Str::limit($response, 4000, '') : null,
            ]);
        } catch (\Throwable) {
            // logging must never break the feature
        }
    }
}
