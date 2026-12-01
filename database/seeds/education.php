<?php
/**
 * Education topics, written from the "E waste management" guide (household waste streams, collection roles)
 * plus practical safety and hazard-handling tips. One tip per line.
 * [title, category, icon, summary, is_hazard, sort, tips[]]
 */
$t = [
 ['Sort at the source: know your waste streams', 'Basics', 'recycle',
  'Separate general trash, dry recyclables, organics and e-waste at home.', 0, 10, [
   'Use separate containers for general waste, dry recyclables (paper, plastic, glass, metal), organics and e-waste.',
   'Label every bin. Our Smart sorting bin and recycling label sets make this easy.',
   'Rinse containers, flatten cardboard boxes and keep recyclables dry and free of grease.',
   'Never mix hazardous items (paints, batteries, chemicals, sharps) with ordinary rubbish.',
   'Remove personal data from phones, laptops and storage devices before handing them over.',
   'Store batteries, chemicals and sharps safely and deliver them to authorised collection points.']],
 ['Electronic waste (e-waste)', 'E-waste', 'cpu',
  'Phones, laptops, TVs, chargers, cables, appliances, LED bulbs and worn-out batteries.', 1, 20, [
   'Examples: mobile phones, tablets, laptops, desktops, routers, keyboards, TVs, monitors, game consoles, speakers, cameras, remote controls.',
   'Small and large appliances count too: microwaves, kettles, blenders, irons, vacuum cleaners, fridges, washing machines and air conditioners.',
   'Never put e-waste in the general bin or burn it. It contains lead, mercury and other toxic metals that poison soil and water.',
   'Do not crack open, crush or dismantle screens, batteries or fridges. Hand them over whole to a specialised e-waste drop-off, take-back programme or scheduled pickup.',
   'Back up and then wipe devices (factory reset) and remove SIM and memory cards before disposal.',
   'Request an e-waste pickup from our Services page and we will route it to a licensed recycler.']],
 ['Batteries and bulbs: fire and chemical risks', 'E-waste', 'battery',
  'Lithium-ion packs, alkaline batteries, CFL and LED lamps need special handling.', 1, 30, [
   'Store used batteries in a dry, cool, non-metal container (our Battery collection pouch works well). Tape the terminals of lithium packs before storage.',
   'A swollen, hot or leaking battery is a fire risk: stop using it, place it in a non-flammable container such as sand or a metal tin away from anything that can burn, and arrange safe collection.',
   'Never throw batteries in a fire or a compactor and never charge a damaged battery.',
   'Handle CFL and fluorescent tubes carefully: they contain mercury vapour. If one breaks, open windows, leave the room for 15 minutes, then clean up with gloves and damp paper (never a vacuum cleaner) and seal everything in a bag.',
   'Keep batteries away from children and pets; button cells are especially dangerous if swallowed. Seek medical help immediately.']],
 ['Organic and yard waste', 'Organic', 'leaf',
  'Food scraps, peels, tea bags, leaves, weeds and lawn clippings.', 0, 40, [
   'Kitchen scraps: fruit and vegetable peels, spoiled produce, bread, grains, eggshells, coffee grounds and tea bags.',
   'Garden waste: leaves, weeds, pruned branches, flowers and lawn clippings.',
   'Compost at home in a bin or pit, or use a municipal or private organic collection service.',
   'Keep meat, bones and oily food out of home compost and bag them as general waste to avoid pests.',
   'Use biodegradable liners in kitchen caddies and empty them regularly so they do not attract flies.']],
 ['Dry recyclables: paper, cardboard, plastic, glass and metal', 'Recyclables', 'recycle',
  'Clean paper, rigid plastics, glass jars and bottles, and tin or aluminium cans.', 0, 50, [
   'Paper and cardboard: newspapers, magazines, office paper, mail, corrugated boxes, paperboard packaging and clean paper bags. Flatten boxes and keep them dry.',
   'Plastics: PET water and soda bottles (#1), HDPE milk jugs and detergent bottles (#2), rigid food tubs. Rinse and let them dry.',
   'Glass: jars and bottles in clear, green or brown. Wrap broken glass in thick paper or cardboard and mark it before binning.',
   'Metals: aluminium drink cans, steel and tin food cans, clean foil trays. Press cut can lids inwards to avoid sharp edges.',
   'Do not recycle greasy pizza boxes, dirty foil or plastic bags full of food residue; place them in general waste.']],
 ['General (residual) waste', 'General', 'trash',
  'Non-recyclable wrappers, contaminated paper, diapers, sanitary items, vacuum dust and broken ceramics.', 0, 60, [
   'General waste is what is left after sorting: food wrappers, soiled paper and cardboard, disposable diapers, sanitary products, vacuum dust and broken ceramics.',
   'Bag it securely in strong liners, tie the bag and place it out only on your collection day to keep pests away.',
   'Wrap diapers and sanitary products before bagging for hygiene.',
   'Keep bins closed and clean; sprinkle odour-control granules and rinse the bin regularly.',
   'Never burn general waste. Open burning of plastics and mixed waste releases toxic smoke that damages lungs.']],
 ['Household hazardous waste (HHW)', 'Hazardous', 'alert',
  'Paints, solvents, motor oil, pesticides, cleaners, pool chemicals, thermometers and fluorescent tubes.', 1, 70, [
   'Examples: leftover latex or oil-based paint, varnish, thinners, used motor oil, antifreeze, garden pesticides, strong household cleaners, pool chemicals and mercury thermometers.',
   'NEVER pour them down drains, onto the ground or into regular trash. Keep them for licensed hazardous-waste collection or a depot.',
   'Keep chemicals in their original container with the label visible. If the label is gone, mark the container clearly with a hazard sticker.',
   'Never mix chemicals. Bleach mixed with ammonia or acids (including some toilet cleaners) releases poisonous gas.',
   'Store upright, tightly closed, in a cool, ventilated place away from food, heat sources, children and pets.',
   'Wear gloves, a mask and goggles when moving or decanting chemicals. Wash hands afterwards.']],
 ['Medical waste, medicines and sharps', 'Hazardous', 'syringe',
  'Expired medicines, needles, syringes, lancets and home test kits.', 1, 80, [
   'Place needles, syringes and lancets straight into a rigid puncture-proof sharps container. Do not recap or bend needles.',
   'Fill the container only to the fill line, close the lid firmly and hand it to an approved sharps disposal programme or health facility.',
   'Return expired or unused medicines to a pharmacy or clinic take-back point. Do not flush them or leave them in household trash.',
   'If you are pricked by a used needle: let the wound bleed, wash with soap and running water, do not squeeze or suck it, and go to a health facility without delay.',
   'Bag used dressings, masks and gloves separately and tie before disposal.']],
 ['Textiles, furniture and bulky items', 'Bulky', 'package',
  'Clothes, shoes, bedding, mattresses, broken furniture and carpets.', 0, 90, [
   'Donate wearable clothes and shoes to charity or textile recycling drop-offs.',
   'Bulky items such as mattresses, old furniture and carpets need a scheduled bulky-item pickup. Book one from our Services page.',
   'Do not leave bulky items on roadsides or riverbanks. That is illegal dumping and blocks drains.',
   'Wear gloves and sturdy shoes when lifting broken furniture and watch for exposed nails.',
   'Minor renovation waste (wood offcuts, tiles, drywall) needs special haulage; tell us the quantity when you book.']],
 ['Safe handling and personal protection (PPE)', 'Safety', 'shield',
  'The gear and habits that keep you safe when dealing with any waste.', 1, 100, [
   'Wear gloves, closed shoes or gumboots, and a mask when handling waste. Add goggles for chemicals and glass.',
   'Never push waste down with your hands or feet. Use a tool and keep fingers clear of sharp edges.',
   'Do not overfill bags. Lift with your legs, keep your back straight and carry heavy bins with a helper.',
   'Wash hands with soap and clean water after every clean-up and before eating, even if you wore gloves.',
   'Cover cuts with a waterproof dressing before starting and keep a first aid kit at hand.',
   'Keep children away from bins, batteries, chemicals and sharps.',
   'In case of a chemical spill: ventilate the room, put on gloves and mask, contain it with absorbent material and scoop it into a sealed bag. Never wash it into drains.',
   'In case of poisoning or chemical contact: rinse skin or eyes with clean water for at least 15 minutes and get medical help. Take the product label with you.']],
 ['Storing and transporting waste at home', 'Safety', 'truck',
  'Keep waste safe between collections and move it without spills or injuries.', 0, 110, [
   'Keep bins on firm ground, with lids, away from kitchen windows and drinking-water points.',
   'Store sorted recyclables dry and covered so that they do not rot or attract pests.',
   'Keep a dedicated hazard box (battery pouch, sharps container, labelled chemical containers) out of reach of children.',
   'Never store petrol, solvents or aerosols near cooking fires, heaters or electrical sockets.',
   'Never burn waste in the compound. It is a health risk to you and your neighbours.']],
 ['Safe water care at home', 'Water care', 'droplets',
  'Treat, filter and store household water so that it is safe to drink.', 0, 120, [
   'Strain visible dirt through a clean cloth, then treat with chlorine tablets or liquid water guard following the label exactly.',
   'Let treated water stand for the time stated on the pack (usually 30 minutes) before drinking. It should have a faint chlorine smell.',
   'Boiling water for at least one minute is an effective alternative where fuel is available.',
   'Store water in a clean, covered container with a tap. Do not dip cups or hands into it.',
   'Replace filter cartridges and ceramic candles on schedule; clean candles gently with a soft brush and clean water.',
   'Keep chlorine products in their original, labelled containers, away from children, and never mix them with other cleaners.']],
 ['Community action: stop illegal dumping', 'Community', 'users',
  'How residents and companies share responsibility, and how to report problems.', 0, 130, [
   'Residents: separate waste at source, prepare it for collection (rinse, flatten, bag) and deliver hazardous items to authorised points.',
   'Collection companies: run scheduled collection for general, recycling and organic waste, provide safe transport and depots for e-waste and hazardous waste, and sort, compost and treat waste responsibly.',
   'Use only licensed waste handlers. Ask to see their licence before handing over hazardous or electronic waste.',
   'Report illegal dumping, overflowing bins and blocked drains on our Services page. Include a landmark so that the crew can find the spot.',
   'Organise neighbourhood clean-ups, wear protective gear and agree a safe place for the collected waste.']],
];
$rows = [];
foreach ($t as [$title, $cat, $icon, $summary, $hazard, $sort, $tips]) {
    $rows[] = ['title' => $title, 'category' => $cat, 'icon' => $icon, 'summary' => $summary, 'content' => implode("\n", $tips),
               'is_hazard' => $hazard, 'is_published' => 1, 'sort_order' => $sort, 'updated_at' => date('Y-m-d H:i:s')];
}
return $rows;
