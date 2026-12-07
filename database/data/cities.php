<?php

/*
| Starter data for the multi-city pages (requirements 22). Delivery times are typical truck transit
| times from Morbi and only a starting point — edit them in Admin → City pages to match your logistics.
| [name, state, delivery, featured, nearby slugs]
*/
return [
    'cities' => [
        ['Ahmedabad', 'Gujarat', '1–2 days', true, ['gandhinagar', 'vadodara', 'rajkot']],
        ['Surat', 'Gujarat', '2 days', true, ['vadodara', 'mumbai', 'nashik']],
        ['Vadodara', 'Gujarat', '1–2 days', true, ['ahmedabad', 'surat', 'indore']],
        ['Rajkot', 'Gujarat', '1 day', true, ['jamnagar', 'bhavnagar', 'ahmedabad']],
        ['Gandhinagar', 'Gujarat', '1–2 days', false, ['ahmedabad', 'vadodara']],
        ['Bhavnagar', 'Gujarat', '1–2 days', false, ['rajkot', 'ahmedabad']],
        ['Jamnagar', 'Gujarat', '1 day', false, ['rajkot', 'ahmedabad']],
        ['Mumbai', 'Maharashtra', '2–3 days', true, ['thane', 'pune', 'nashik', 'surat']],
        ['Thane', 'Maharashtra', '2–3 days', false, ['mumbai', 'pune', 'nashik']],
        ['Pune', 'Maharashtra', '3 days', true, ['mumbai', 'thane', 'nashik']],
        ['Nashik', 'Maharashtra', '2–3 days', false, ['mumbai', 'pune', 'surat']],
        ['Nagpur', 'Maharashtra', '3–4 days', false, ['bhopal', 'hyderabad', 'indore']],
        ['Jaipur', 'Rajasthan', '2–3 days', true, ['udaipur', 'jodhpur', 'delhi']],
        ['Udaipur', 'Rajasthan', '2 days', false, ['jaipur', 'jodhpur', 'ahmedabad']],
        ['Jodhpur', 'Rajasthan', '2 days', false, ['jaipur', 'udaipur']],
        ['Delhi', 'Delhi', '3 days', true, ['gurugram', 'noida', 'jaipur', 'chandigarh']],
        ['Gurugram', 'Haryana', '3 days', false, ['delhi', 'noida', 'jaipur']],
        ['Noida', 'Uttar Pradesh', '3 days', false, ['delhi', 'gurugram', 'lucknow']],
        ['Indore', 'Madhya Pradesh', '2–3 days', true, ['bhopal', 'vadodara', 'udaipur']],
        ['Bhopal', 'Madhya Pradesh', '3 days', false, ['indore', 'nagpur']],
        ['Bengaluru', 'Karnataka', '4–5 days', true, ['chennai', 'coimbatore', 'hyderabad']],
        ['Hyderabad', 'Telangana', '3–4 days', true, ['bengaluru', 'nagpur', 'chennai']],
        ['Chennai', 'Tamil Nadu', '5 days', false, ['bengaluru', 'coimbatore', 'hyderabad']],
        ['Coimbatore', 'Tamil Nadu', '5 days', false, ['kochi', 'bengaluru', 'chennai']],
        ['Kochi', 'Kerala', '5–6 days', false, ['coimbatore', 'bengaluru']],
        ['Lucknow', 'Uttar Pradesh', '4 days', false, ['noida', 'delhi', 'patna']],
        ['Chandigarh', 'Chandigarh', '3–4 days', false, ['ludhiana', 'delhi']],
        ['Ludhiana', 'Punjab', '3–4 days', false, ['chandigarh', 'delhi']],
        ['Kolkata', 'West Bengal', '5–6 days', false, ['patna']],
        ['Patna', 'Bihar', '5 days', false, ['kolkata', 'lucknow']],
    ],

    // category slug => [keyword, url slug, typical uses]
    'templates' => [
        'polished-glazed-vitrified-tiles' => ['PGVT Tiles', 'pgvt-tiles', 'living rooms, showrooms, hotel lobbies and premium apartments'],
        'glazed-vitrified-tiles' => ['GVT Tiles', 'gvt-tiles', 'homes, offices, schools and hospitals where a matt, easy-care floor is needed'],
        'porcelain-slabs' => ['Porcelain Slabs', 'porcelain-slabs', 'large floors, feature walls, kitchen counters and commercial lobbies with few grout lines'],
        'wood-look-plank-tiles' => ['Wooden Plank Tiles', 'wooden-plank-tiles', 'bedrooms, restaurants and offices that want a wood look without termites or polishing'],
        'full-body-porcelain-tiles' => ['Full Body Porcelain Tiles', 'full-body-tiles', 'malls, airports, factories and other high-traffic areas where chips must not show'],
        'double-charge-vitrified-tiles' => ['Double Charge Vitrified Tiles', 'double-charge-tiles', 'offices, shops, corridors and staircases that take heavy daily footfall'],
        'outdoor-parking-tiles' => ['Parking Tiles', 'parking-tiles', 'car parks, driveways, terraces, balconies and pool surrounds'],
        'ceramic-wall-tiles' => ['Ceramic Wall Tiles', 'wall-tiles', 'kitchen and bathroom walls, dados and exterior elevations'],
        'porcelain-mosaic-tiles' => ['Mosaic Tiles', 'mosaic-tiles', 'bathroom walls, shower floors, kitchen backsplashes and feature walls'],
    ],

    'intros' => [
        'Looking for {keyword} in {city}? We manufacture them in Morbi and deliver directly to dealers, builders and contractors in {city}, usually in {delivery}.',
        'Buy {keyword} in {city}, {state} straight from the factory: choose the design and size, send an inquiry, and get a delivered price for your site in {city}.',
        '{keyword} for projects in {city} — factory-direct prices, full truck or mixed loads, and delivery to {city} in about {delivery} from our Morbi plant.',
    ],

    'bodies' => [
        '<h2>{keyword} supply in {city}</h2><p>Dealers, builders and contractors in {city} buy {keyword} from us for {uses}. Because the tiles come straight from our Morbi factory, you get the current design range and a price without distributor margins.</p><h2>How ordering works for {city}</h2><ol><li><strong>Pick designs and sizes</strong> from the collection below, or ask us for the latest catalogue.</li><li><strong>Send an inquiry</strong> with the approximate area in sq ft or sq m and your delivery address in {city}.</li><li><strong>Get a delivered price</strong> including freight to {city}, then confirm the order.</li><li><strong>Dispatch by truck</strong> — typical transit to {city} is {delivery}.</li></ol><h2>Checking quality before you buy</h2><p>Ask for samples or a video call from the factory floor. Check the batch (shade) number on every box and keep the same batch for one room — this matters for large {city} projects that are delivered in several loads.</p>',
        '<h2>Why buyers in {city} order {keyword} direct</h2><p>{keyword} are a popular choice in {city} for {uses}. Ordering from the manufacturer gives you three things a local stockist often cannot: the full size range, consistent shades across a large quantity, and a clear lead time for your project.</p><h2>Delivery to {city}, {state}</h2><p>We load at Morbi and send tiles to {city} by road. A typical delivery takes {delivery}. Full-truck orders are the most economical; for smaller quantities ask about mixed loads with other designs.</p><h2>Documents with every order</h2><ul><li>GST invoice and e-way bill for the consignment</li><li>Packing list with batch and shade numbers</li><li>Technical data (size, thickness, water absorption) on request</li></ul>',
        '<h2>{keyword} for {city} projects</h2><p>From single homes to large sites in {city}, {keyword} suit {uses}. Tell us the room or project type and we will suggest the right finish, size and thickness.</p><h2>What to include in your inquiry</h2><ul><li>Design name or a photo of the look you want</li><li>Size (for example 600 × 1200 mm) and the approximate area</li><li>Delivery location in {city} and when you need the tiles</li></ul><p>We reply with availability, a factory price and the freight to {city}. Typical transit is {delivery} after dispatch.</p><h2>After delivery</h2><p>Unload boxes flat and keep them dry. Order around 5–10% extra for cutting and future repairs, from the same batch.</p>',
    ],

    'faqs' => [
        ['q' => 'Do you deliver {keyword} to {city}?', 'a' => 'Yes. We dispatch {keyword} from our Morbi factory to {city} by truck. Typical transit time is {delivery} after the order is ready.'],
        ['q' => 'What is the price of {keyword} in {city}?', 'a' => 'The price depends on the design, size, quantity and freight to {city}. Send an inquiry with the area you need and we will reply with a delivered price.'],
        ['q' => 'Is there a minimum order for {city}?', 'a' => 'Full-truck loads give the best freight rate to {city}. For smaller quantities we can often combine designs into one load — ask our team.'],
        ['q' => 'Can I see samples before ordering?', 'a' => 'Yes. Ask for samples or a video call from the factory. Always check the batch number on the boxes when the tiles arrive in {city}.'],
    ],
];
