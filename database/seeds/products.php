<?php
/**
 * Product catalogue. Four purpose-based categories. Prices run from KES 20 (lowest) to KES 2,500 (highest)
 * to keep the "reliable and affordable" motto. [name, category, price, purpose, description, color, icon]
 */
$p = [
 // ---- Waste tools ----
 ['Smart sorting bin', 'Waste tools', 1850, 'Separate recyclables from general waste at home', 'Two-compartment bin for easy home sorting.', 'mint', 'trash'],
 ['Heavy-duty trash bags', 'Waste tools', 350, 'Carry general waste without leaks or tears', 'Pack of 20 leak-resistant black bags.', 'blue', 'package'],
 ['Biodegradable bin liners', 'Waste tools', 90, 'Line kitchen bins for food and organic scraps', 'Roll of 10 compostable liners, 30 litre.', 'mint', 'leaf'],
 ['Recycling label sticker set', 'Waste tools', 20, 'Mark bins as paper, plastic, glass, metal or organic', 'Colour-coded waterproof stickers, set of 6.', 'blue', 'recycle'],
 ['Garden waste sacks', 'Waste tools', 150, 'Collect leaves, prunings and grass clippings', 'Pack of 5 sturdy woven sacks.', 'mint', 'leaf'],
 ['Dustpan and brush set', 'Waste tools', 180, 'Sweep up dry household waste and broken glass fragments', 'Long-handled set with hanging loop.', 'peach', 'sparkles'],
 ['Kitchen compost caddy', 'Waste tools', 650, 'Collect food scraps before composting', '5-litre lidded caddy with carry handle.', 'mint', 'leaf'],
 ['Litter picker tool', 'Waste tools', 450, 'Pick up litter safely without bending or touching it', '80 cm lightweight reaching tool for community clean-ups.', 'blue', 'hand'],
 ['Pedal bin, 12 litre', 'Waste tools', 1200, 'Hands-free general waste bin for kitchens and clinics', 'Soft-close lid and removable inner bucket.', 'blue', 'trash'],
 ['120 litre wheelie bin with lid', 'Waste tools', 2500, 'Bulk storage for estates, schools and small businesses', 'UV-stable wheeled bin sized for weekly collection.', 'mint', 'trash'],
 // ---- Sanitary care ----
 ['Antibacterial soap bar', 'Sanitary care', 45, 'Everyday hand washing to stop germs spreading', '100 g bar, suitable for the whole family.', 'peach', 'sparkles'],
 ['Reusable cleaning gloves', 'Sanitary care', 280, 'Protect hands during every clean-up', 'Durable, comfortable protection for every clean-up.', 'yellow', 'hand'],
 ['Hand sanitiser, 100 ml', 'Sanitary care', 120, 'Clean hands when there is no running water', 'Alcohol-based gel with pocket-size flip cap.', 'peach', 'sparkles'],
 ['Liquid hand wash, 500 ml', 'Sanitary care', 180, 'Refillable hand washing for homes and schools', 'Gentle pump-bottle soap.', 'peach', 'droplets'],
 ['Heavy-duty scrubbing brush', 'Sanitary care', 150, 'Scrub bins, floors and drains clean', 'Stiff-bristle brush with comfortable grip.', 'peach', 'sparkles'],
 ['Sanitary wipes, 80 pack', 'Sanitary care', 160, 'Quick wipe-down of surfaces and hands', 'Alcohol-free disinfecting wipes.', 'peach', 'sparkles'],
 ['Toilet disinfectant, 750 ml', 'Sanitary care', 220, 'Kill germs in toilets and latrines', 'Thick-bleach formula for pits and bowls.', 'peach', 'shield'],
 ['Multi-purpose disinfectant, 1 litre', 'Sanitary care', 260, 'Disinfect bins, floors and kitchen surfaces', 'Dilutable concentrate, makes up to 10 litres.', 'peach', 'shield'],
 ['Bin odour-control granules', 'Sanitary care', 300, 'Keep bins fresh and keep flies away', '500 g shaker, non-toxic to pets.', 'peach', 'leaf'],
 ['Soft hand towels', 'Sanitary care', 600, 'Dry hands hygienically after washing', 'Pack of 4 washable cotton hand towels.', 'peach', 'sparkles'],
 ['Mop and bucket set', 'Sanitary care', 1500, 'Floor cleaning for homes, shops and classrooms', 'Wringer bucket with replaceable cotton mop head.', 'blue', 'package'],
 // ---- Health & safety ----
 ['Disposable face mask', 'Health & safety', 20, 'Protect against dust and droplets while handling waste', 'Single 3-ply mask with nose clip.', 'yellow', 'shield'],
 ['Hazard warning labels', 'Health & safety', 60, 'Mark chemical, battery and sharps containers', 'Yellow self-adhesive hazard labels, set of 10.', 'yellow', 'alert'],
 ['Disposable gloves, pair', 'Health & safety', 30, 'One-use protection for dirty or unknown waste', 'Latex-free, powder-free pair.', 'yellow', 'hand'],
 ['Battery collection pouch', 'Health & safety', 120, 'Store used batteries safely until drop-off', 'Fire-resistant pouch with zip seal.', 'yellow', 'battery'],
 ['FFP2 dust masks, 3 pack', 'Health & safety', 250, 'Filter fine dust, ash and fumes during clean-ups', 'Moulded respirator masks with adjustable strap.', 'yellow', 'shield'],
 ['Hi-vis reflective vest', 'Health & safety', 350, 'Stay visible during roadside or community clean-ups', 'Adjustable vest with reflective strips.', 'yellow', 'vest'],
 ['Safety goggles', 'Health & safety', 400, 'Protect eyes from splashes and flying debris', 'Anti-fog, clear impact-resistant lenses.', 'yellow', 'eye'],
 ['Puncture-proof sharps container', 'Health & safety', 450, 'Dispose of needles, lancets and syringes safely', '1-litre rigid container with locking lid.', 'yellow', 'syringe'],
 ['Rubber gumboots', 'Health & safety', 1100, 'Keep feet safe from broken glass, wet and chemicals', 'Slip-resistant steel-cap-free rubber boots.', 'yellow', 'shield'],
 ['Reusable work coveralls', 'Health & safety', 1400, 'Full-body cover for waste handling and spills', 'Washable polycotton coverall with zip front.', 'yellow', 'vest'],
 ['Household first aid kit', 'Health & safety', 1600, 'Treat cuts, burns and minor injuries on the spot', '60-piece kit in a wall-mount case.', 'yellow', 'plus'],
 ['Small chemical spill kit', 'Health & safety', 1800, 'Contain and mop up paint, oil or cleaner spills', 'Absorbent pads, gloves, bags and instructions.', 'yellow', 'flask'],
 // ---- Water care ----
 ['Cloth pre-filter squares', 'Water care', 20, 'Strain visible dirt from water before treatment', 'Pack of 2 washable muslin squares.', 'sky', 'droplets'],
 ['Liquid water guard, 50 ml', 'Water care', 50, 'Treat drinking water with chlorine', 'One bottle treats about 1,000 litres.', 'aqua', 'droplets'],
 ['Water purification sachets', 'Water care', 150, 'Make cloudy water safe to drink while travelling', 'Pack of 10 single-use sachets.', 'aqua', 'droplets'],
 ['Chlorine water tabs', 'Water care', 520, 'Disinfect stored household water', 'Safe treatment for 50 litres of water.', 'aqua', 'shield'],
 ['Water test strips, 10 pack', 'Water care', 650, 'Check chlorine level and water quality at home', 'Quick colour-chart strips with guide.', 'aqua', 'flask'],
 ['20 litre water jerrican with tap', 'Water care', 750, 'Store treated water safely with a clean dispensing tap', 'Food-grade lidded container.', 'sky', 'droplets'],
 ['Ceramic filter candle', 'Water care', 800, 'Replace the candle in gravity filters', 'Fine-pore ceramic candle, long life.', 'sky', 'droplets'],
 ['Tap filter replacement cartridge', 'Water care', 950, 'Keep the PureFlow tap filter working properly', 'Fits PureFlow tap filter; replace every 3 months.', 'sky', 'droplets'],
 ['Gravity water filter bucket', 'Water care', 2200, 'Filter water for a whole family without electricity', '15 litre two-stage bucket with ceramic candle.', 'sky', 'droplets'],
 ['PureFlow tap filter', 'Water care', 2400, 'Household filtration for better-tasting, safer water', 'Household filtration for better-tasting water.', 'sky', 'droplets'],
 ['Under-sink water purifier', 'Water care', 2500, 'Fully plumbed filtration for a kitchen or small school', 'Three-stage cartridge system with its own tap.', 'aqua', 'shield'],
];
$rows = [];
foreach ($p as [$name, $cat, $price, $purpose, $desc, $color, $icon]) {
    $rows[] = ['name' => $name, 'category' => $cat, 'purpose' => $purpose, 'description' => $desc, 'unit_price' => $price,
               'stock' => 100, 'is_available' => 1, 'color' => $color, 'icon' => $icon, 'created_at' => date('Y-m-d H:i:s')];
}
return $rows;
