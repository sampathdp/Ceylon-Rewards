/**
 * Centralized Luxury Image Registry.
 * High-definition, editorial photography curated specifically for Ceylon Rewards.
 * Captures Sri Lankan luxury hospitality: heritage colonial verandas,
 * tropical modernist courtyards, serene Ayurvedic pavilions, emerald tea hills,
 * and intimate candlelit dining rooms.
 */
const u = (id: string, w = 1800) =>
  `https://images.unsplash.com/photo-${id}?auto=format&fit=crop&q=85&w=${w}`;

export const images = {
  brand: {
    logo: "/brand/rewards-logo.png",
    cardFront: "/brand/card-front.jpg",
    cardBack: "/brand/card-back.jpg",
  },
  // Hero: Ultra-luxury tropical cliffside pool villa at twilight overlooking the ocean
  hero: u("1571896349842-33c89424de2d", 2400),

  // Home hero slides: generated (ComfyUI, SDXL Juggernaut XL v9) for this site, composed with the
  // subject on the right and calm space on the left for the headline. 2016 x 1152 JPEG.
  heroSlides: {
    southernCoast: "/images/hero/southern-coast.jpg",
    teaCountry: "/images/hero/tea-country.jpg",
    colomboFort: "/images/hero/colombo-fort.jpg",
    fineDining: "/images/hero/fine-dining.jpg",
    ayurveda: "/images/hero/ayurveda.jpg",
  },

  // Restaurants & Fine Dining
  restaurants: u("1517248135467-4c7edcad34c4"),
  restaurants2: u("1550966871-3ed3cdb5ed0c"), // The Gallery Cafe candlelit table
  restaurants3: u("1544025162-d76694265947"), // Wood-fired gourmet cuisine

  // Hotels & Heritage Resorts
  hotels: u("1566073771259-6a8506099945"), // Clifftop boutique hotel & infinity pool
  hotels2: u("1582719508461-905c673771fd"), // Galle Face oceanfront colonial terrace
  hotels3: u("1578683010236-d716f9a3f461"), // Opulent private suite with warm mood light

  // Spas & Wellness Pavilions
  spas: u("1540555700478-4be289fbecef"), // Lotus Ayurvedic spa stone bath with petals
  spas2: u("1600334089648-b0d9d3028eb2"), // Hydrotherapy and massage sanctuary
  spas3: u("1544161515-4ab6ce6db874"), // Quiet zen treatment pavilion

  // Salons & Private Grooming
  salons: u("1560066984-138dadb4c035"), // High-end minimalist salon with brass mirrors
  salons2: u("1522337360788-8b13dee7a37e"),

  // Specialty Cafés & Roasters
  cafes: u("1495474472287-4d71bcdd2085"), // Single-origin Ceylon coffee & artisan barista
  cafes2: u("1501339847302-ac426a4a7cbb"), // Sunlit courtyard cafe in heritage fort

  // Haute Handlooms & Design Boutiques
  shopping: u("1441986300917-64674bd600d8"), // Luxury curated boutique & handloom silks
  shopping2: u("1490481651871-ab68de25d43d"), // Designer showroom

  // Curated Island Experiences
  experiences: u("1586611292717-f828b167408c"), // Emerald Ceylon tea hills at sunrise
  experiences2: u("1544735716-392fe2489ffa"), // Nuwara Eliya mountain trails & retreats

  // Nightlife & Speakeasies
  entertainment: u("1514933651103-005eec06c04b"), // Velvet Room speakeasy & crystal glassware

  // Coastal & Island Escapes
  beach: u("1507525428034-b723cf961d3e"), // Turquoise bay in Trincomalee
  beach2: u("1544551763-46a013bb70d5"), // Clifftop sunset over Mirissa
  resort: u("1520250497591-112f2f40a3f4"), // Bentota private beachfront villas

  // Editorial & About
  about: u("1540541338287-41700207dee6", 2000), // Panoramic tropical resort vista
  about2: u("1586611292717-f828b167408c"),
  lounge: u("1572116469724-7561c2e2cbfb"), // Rooftop cocktail lounge overlooking Colombo
} as const;

export type ImageKey = keyof typeof images;
