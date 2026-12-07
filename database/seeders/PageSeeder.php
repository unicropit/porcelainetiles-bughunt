<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Starter content for the static pages. Only creates pages that don't exist,
 * so re-running never overwrites edits made in the admin.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::pages() as $slug => $page) {
            Page::firstOrCreate(['slug' => $slug], $page);
        }
    }

    public static function pages(): array
    {
        return [
            'about' => [
                'title' => 'About Us — Porcelain Tile Manufacturer in Morbi',
                'meta_title' => 'About Us | Porcelain & Vitrified Tile Manufacturer, Morbi',
                'meta_description' => 'Porcelain and vitrified tile manufacturer in Morbi, Gujarat, supplying dealers, builders and contractors across India. PGVT, GVT, slabs, plank and parking tiles.',
                'body' => <<<'HTML'
<p>We are a porcelain and vitrified tile manufacturer based in <strong>Morbi, Gujarat</strong> — the city that makes most of India's tiles. We make floor tiles, wall tiles and large format porcelain slabs for homes, shops, offices and projects, and deliver them by truck to dealers, builders and contractors across India.</p>
<h2>What we make</h2>
<ul>
<li><strong>Polished glazed vitrified tiles (PGVT)</strong> — high gloss marble and onyx designs in 600×600, 600×1200 and 800×800 mm.</li>
<li><strong>Glazed vitrified tiles (GVT)</strong> — matt, satin, carving and rustic finishes in concrete, stone, travertine and terrazzo looks.</li>
<li><strong>Large format porcelain slabs</strong> — 800×1600, 800×2400 and 1200×2400 mm for floors, feature walls and countertops.</li>
<li><strong>Wood look plank tiles</strong> — oak, walnut, ash and teak designs in 200×1200 mm and more.</li>
<li><strong>Full body and double charge tiles</strong> — for malls, hospitals, schools, offices and other busy floors.</li>
<li><strong>Outdoor, parking and anti-skid tiles</strong> — pavers, heavy-duty parking tiles and anti-skid bathroom tiles.</li>
<li><strong>Ceramic wall tiles</strong> — kitchen, bathroom and elevation tiles in 300×600 and 300×450 mm.</li>
</ul>
<h2>Quality you can check</h2>
<p>Tiles are sorted by shade and calibre, and the batch code is printed on every box so repeat orders match. Ask us for samples, technical data sheets and test reports for the designs you are considering, or for a video call from the factory floor.</p>
<h2>Who we work with</h2>
<ul>
<li><strong>Tile dealers and distributors</strong> across India.</li>
<li><strong>Builders, contractors and architects</strong>, with project pricing, samples and scheduled deliveries.</li>
<li><strong>Retail showrooms and institutions</strong> such as hotels, hospitals and schools.</li>
</ul>
<h2>How ordering works</h2>
<p>Browse the catalogue, send an inquiry with the designs, sizes and area, and our sales team replies with a delivered price, stock and dispatch date. We don't take payment online — every order is confirmed directly with you in a written quotation with a GST invoice.</p>
<p>For dealership or project inquiries, visit our <a href="/contact">Contact page</a>, request a callback or message us on WhatsApp.</p>
HTML,
            ],
            'privacy-policy' => [
                'title' => 'Privacy Policy',
                'meta_title' => null,
                'meta_description' => 'How we collect, use and protect information shared through this website.',
                'body' => <<<'HTML'
<p><em>Please have this policy reviewed by your legal adviser before launch.</em></p>
<h2>Information we collect</h2>
<p>When you submit an enquiry, quote request or contact form we collect the details you provide, such as your name, company, phone number, email, city or country and message.</p>
<p>We also record how the website is used — pages and tiles viewed, buttons clicked (for example WhatsApp or call buttons), the website or campaign that referred you, and your device and browser type. This is linked to a random identifier stored in your browser, and is connected to your enquiry once you submit one.</p>
<h2>How we use it</h2>
<ul>
<li>To reply to enquiries and send quotations, catalogues and samples.</li>
<li>To understand which designs and sizes interest you so our team can advise you better.</li>
<li>To improve the website and our product range.</li>
</ul>
<p>We don't sell your personal data. We share it only with service providers that help us run the website, communicate with you or deliver your order, or when required by law.</p>
<h2>Your choices</h2>
<p>You can ask us to access, correct or delete your personal data, or withdraw consent for tracking, by contacting us using the details on the Contact page. You can also clear cookies in your browser at any time.</p>
<h2>Retention</h2>
<p>Enquiry records are kept while we have a business relationship with you and as required for accounting and legal purposes. Anonymous browsing data is deleted after a limited period.</p>
<h2>Contact</h2>
<p>Questions about this policy can be sent through our <a href="/contact">Contact page</a>.</p>
HTML,
            ],
            'terms-conditions' => [
                'title' => 'Terms & Conditions',
                'meta_title' => null,
                'meta_description' => 'Terms for using this website and requesting quotations for porcelain and ceramic tiles.',
                'body' => <<<'HTML'
<p><em>Please have these terms reviewed by your legal adviser before launch.</em></p>
<h2>Use of this website</h2>
<p>This website presents our tiles for business buyers. Colours on screen and in pictures can differ from the actual product, and natural-look designs have several faces, so every tile is not identical. Always check a physical sample before ordering.</p>
<h2>Enquiries and quotations</h2>
<p>Submitting an enquiry or adding tiles to an enquiry cart does not create an order or a contract. Prices, stock, minimum order quantities, packing and delivery terms are confirmed in a written quotation from our sales team. No payment is collected on this website.</p>
<h2>Orders</h2>
<p>An order is confirmed only when both parties agree on the quotation. Payment, dispatch, shade and calibre, breakage and returns follow the terms stated in that quotation or invoice.</p>
<h2>Shade and size variation</h2>
<p>Tiles are fired at over 1,150 °C and small differences in shade and calibre between production batches are normal. Each carton shows its batch, shade and calibre codes. Order the full quantity for one area at the same time and do not mix batches on one floor.</p>
<h2>Intellectual property</h2>
<p>Text, images, designs, logos and product information on this website may not be reused without written permission.</p>
<h2>Limitation of liability</h2>
<p>We work to keep information accurate but don't guarantee it is complete or error-free. We are not responsible for problems caused by incorrect installation, unsuitable adhesives or use of a tile outside its recommended application.</p>
<h2>Governing law</h2>
<p>These terms are governed by the laws of India, subject to the jurisdiction of courts in Morbi, Gujarat.</p>
HTML,
            ],
            'shipping-policy' => [
                'title' => 'Shipping & Export',
                'meta_title' => 'Shipping & Export — Tiles from Morbi, India',
                'meta_description' => 'How we pack and ship porcelain tiles: truck loads across India and FCL containers from Mundra and Kandla ports worldwide.',
                'body' => <<<'HTML'
<h2>Dispatch within India</h2>
<p>Orders are dispatched ex-factory Morbi by full or part truck load. We can arrange transport to your city at actual cost, or load your own vehicle. Typical dispatch is within 10–15 working days of order confirmation, faster for ready stock.</p>
<h2>Export shipments</h2>
<p>We ship full container loads (FCL) from Mundra and Kandla ports on FOB, CFR or CIF terms. A 20 ft container usually carries about 1,200–1,400 sq m of 600×600 or 600×1200 mm tiles, depending on thickness and packing. Mixed designs and sizes in one container are welcome.</p>
<h2>Packing</h2>
<ul>
<li>Strong 5-ply export cartons with corner protectors and batch, shade and calibre codes.</li>
<li>Heat-treated / fumigated wooden pallets, or wooden crates for large slabs.</li>
<li>Your own brand and carton design on request (private label).</li>
</ul>
<h2>Documents</h2>
<p>Commercial invoice, packing list, bill of lading, certificate of origin, fumigation certificate and any test reports required by your country.</p>
HTML,
            ],
            'refund-returns' => [
                'title' => 'Returns & Breakage',
                'meta_title' => null,
                'meta_description' => 'What happens if tiles arrive broken, or if you need to return or add to an order.',
                'body' => <<<'HTML'
<h2>Breakage in transit</h2>
<p>Please check the load when it arrives. If more than 2% of the tiles are broken, send photos of the damaged cartons within 48 hours of delivery and we will replace them with your next order or credit them, as agreed in your quotation.</p>
<h2>Returns</h2>
<p>Because tiles are made and sorted by batch, we do not accept returns of correctly supplied, undamaged tiles unless agreed in writing before dispatch.</p>
<h2>Additional quantity</h2>
<p>We keep a record of the batch supplied to you. For extra quantity, share the batch code from the carton and we will try to supply the same shade and calibre from stock.</p>
HTML,
            ],
        ];
    }
}
