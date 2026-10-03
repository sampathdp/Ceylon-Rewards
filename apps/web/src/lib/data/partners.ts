import { images } from "@/lib/images";

export type OpeningHours = { day: string; hours: string };

export type Partner = {
  id: string;
  name: string;
  slug: string;
  /** Monogram shown when no logo asset exists */
  logoText: string;
  logo?: string;
  coverImage: string;
  category: string; // Category.slug
  location: string;
  district: string;
  description: string;
  discount: number; // percent
  offerTitle: string;
  offerDescription: string;
  terms: string[];
  openingHours: OpeningHours[];
  tags: string[];
  featured: boolean;
  active: boolean;
};

const daily = (hours: string): OpeningHours[] => [
  { day: "Monday – Friday", hours },
  { day: "Saturday – Sunday", hours },
];

const baseTerms = [
  "Present your Ceylon Rewards card or QR code before requesting the bill.",
  "Discount applies to the member and valid card only.",
  "Cannot be combined with other promotions unless stated.",
  "Partner reserves the right to amend offers. Illustrative offers.",
];

type Seed = Omit<Partner, "terms" | "openingHours" | "active"> & { hours: string };

const seeds: Seed[] = [
  {
    id: "p01",
    name: "The Gallery Café",
    slug: "the-gallery-cafe",
    logoText: "GC",
    coverImage: images.restaurants2,
    category: "restaurants",
    location: "Colombo 03",
    district: "Colombo",
    description:
      "An intimate dining experience in a converted architect's studio, known for slow-cooked island flavours.",
    discount: 15,
    offerTitle: "15% off dining",
    offerDescription: "Enjoy 15% off your à la carte bill with your Ceylon Rewards membership.",
    hours: "11:00 – 22:30",
    tags: ["dining", "colombo"],
    featured: true,
  },
  {
    id: "p02",
    name: "Galle Face Terrace",
    slug: "galle-face-terrace",
    logoText: "GF",
    coverImage: images.hotels2,
    category: "hotels",
    location: "Colombo 01",
    district: "Colombo",
    description: "Seafront heritage hotel with sunset terraces and a century of hospitality.",
    discount: 15,
    offerTitle: "15% off selected dining",
    offerDescription: "Enjoy selected dining experiences with your Ceylon Rewards membership.",
    hours: "Open 24 hours",
    tags: ["hotel", "heritage", "sea view"],
    featured: true,
  },
  {
    id: "p03",
    name: "Lotus Ayurveda Spa",
    slug: "lotus-ayurveda-spa",
    logoText: "LA",
    coverImage: images.spas,
    category: "spas",
    location: "Galle Fort",
    district: "Galle",
    description: "Traditional Ayurvedic therapies in a quiet courtyard inside the fort walls.",
    discount: 10,
    offerTitle: "10% off treatments",
    offerDescription: "Take 10% off signature therapies and rituals, any day of the week.",
    hours: "09:00 – 20:00",
    tags: ["wellness", "ayurveda", "galle"],
    featured: true,
  },
  {
    id: "p04",
    name: "Maison Ivory Salon",
    slug: "maison-ivory-salon",
    logoText: "MI",
    coverImage: images.salons,
    category: "salons",
    location: "Colombo 07",
    district: "Colombo",
    description: "A private salon for colour, cuts and bridal styling by award-winning stylists.",
    discount: 10,
    offerTitle: "10% off services",
    offerDescription: "Enjoy 10% off hair and beauty services.",
    hours: "09:30 – 19:30",
    tags: ["hair", "beauty"],
    featured: true,
  },
  {
    id: "p05",
    name: "Cinnamon & Co. Roasters",
    slug: "cinnamon-co-roasters",
    logoText: "CC",
    coverImage: images.cafes,
    category: "cafes",
    location: "Kandy",
    district: "Kandy",
    description:
      "Single-origin Ceylon coffee roasted in small batches, with a pastry counter to match.",
    discount: 10,
    offerTitle: "10% off every order",
    offerDescription: "Enjoy 10% off coffee, pastries and retail beans.",
    hours: "07:30 – 19:00",
    tags: ["coffee", "kandy"],
    featured: false,
  },
  {
    id: "p06",
    name: "Atelier Serendib",
    slug: "atelier-serendib",
    logoText: "AS",
    coverImage: images.shopping,
    category: "shopping",
    location: "Colombo 07",
    district: "Colombo",
    description: "Contemporary Sri Lankan fashion and handloom pieces from independent designers.",
    discount: 10,
    offerTitle: "10% off in store",
    offerDescription: "Enjoy 10% off regular-priced items.",
    hours: "10:00 – 20:00",
    tags: ["fashion", "handloom"],
    featured: true,
  },
  {
    id: "p07",
    name: "Tides Beach Resort",
    slug: "tides-beach-resort",
    logoText: "TB",
    coverImage: images.resort,
    category: "hotels",
    location: "Bentota",
    district: "Galle",
    description:
      "Barefoot luxury on the southern coast, with villas that open straight onto the sand.",
    discount: 20,
    offerTitle: "20% off weekend stays",
    offerDescription: "Enjoy 20% off weekend stays, subject to availability.",
    hours: "Open 24 hours",
    tags: ["beach", "weekend stays", "resort"],
    featured: true,
  },
  {
    id: "p08",
    name: "Ember Grill House",
    slug: "ember-grill-house",
    logoText: "EG",
    coverImage: images.restaurants3,
    category: "restaurants",
    location: "Galle",
    district: "Galle",
    description: "Wood-fired seafood and grills served beside the old Dutch ramparts.",
    discount: 12,
    offerTitle: "12% off dinner",
    offerDescription: "Enjoy 12% off dinner service, Sunday to Thursday.",
    hours: "17:30 – 23:00",
    tags: ["dining", "seafood", "galle"],
    featured: false,
  },
  {
    id: "p09",
    name: "Still Water Wellness",
    slug: "still-water-wellness",
    logoText: "SW",
    coverImage: images.spas2,
    category: "spas",
    location: "Colombo 05",
    district: "Colombo",
    description: "Massage, facials and hydrotherapy in a calm urban sanctuary.",
    discount: 15,
    offerTitle: "15% off massage",
    offerDescription: "Enjoy 15% off 60 and 90-minute massages.",
    hours: "10:00 – 21:00",
    tags: ["spa", "massage"],
    featured: false,
  },
  {
    id: "p10",
    name: "Highland Escapes",
    slug: "highland-escapes",
    logoText: "HE",
    coverImage: images.experiences2,
    category: "experiences",
    location: "Nuwara Eliya",
    district: "Nuwara Eliya",
    description: "Guided tea-country trails, tastings and weekend retreats in the hills.",
    discount: 10,
    offerTitle: "10% off guided trips",
    offerDescription: "Enjoy 10% off guided experiences and weekend packages.",
    hours: "08:00 – 18:00",
    tags: ["adventure", "weekend stays", "tea"],
    featured: true,
  },
  {
    id: "p11",
    name: "Velvet Room Lounge",
    slug: "velvet-room-lounge",
    logoText: "VR",
    coverImage: images.entertainment,
    category: "entertainment",
    location: "Colombo 02",
    district: "Colombo",
    description: "Craft cocktails and live sets in a low-lit rooftop lounge.",
    discount: 10,
    offerTitle: "10% off food & drinks",
    offerDescription: "Enjoy 10% off your bill, Monday to Thursday.",
    hours: "17:00 – 01:00",
    tags: ["nightlife", "cocktails"],
    featured: false,
  },
  {
    id: "p12",
    name: "Maple & Thread Boutique",
    slug: "maple-thread-boutique",
    logoText: "MT",
    coverImage: images.shopping2,
    category: "shopping",
    location: "Kandy",
    district: "Kandy",
    description: "Curated homeware, linens and gifts from artisans across the island.",
    discount: 8,
    offerTitle: "8% off purchases",
    offerDescription: "Enjoy 8% off selected homeware and gifts.",
    hours: "09:30 – 18:30",
    tags: ["home", "gifts"],
    featured: false,
  },
  {
    id: "p13",
    name: "Sapphire Bay Hotel",
    slug: "sapphire-bay-hotel",
    logoText: "SB",
    coverImage: images.hotels,
    category: "hotels",
    location: "Mirissa",
    district: "Matara",
    description: "A boutique clifftop hotel with an infinity pool above the bay.",
    discount: 15,
    offerTitle: "15% off room rates",
    offerDescription: "Enjoy 15% off best available room rates.",
    hours: "Open 24 hours",
    tags: ["hotel", "beach", "weekend stays"],
    featured: false,
  },
  {
    id: "p14",
    name: "Saffron Table",
    slug: "saffron-table",
    logoText: "ST",
    coverImage: images.lounge,
    category: "restaurants",
    location: "Colombo 06",
    district: "Colombo",
    description: "Modern Sri Lankan tasting menus built on heirloom spices.",
    discount: 15,
    offerTitle: "15% off tasting menu",
    offerDescription: "Enjoy 15% off the chef's tasting menu.",
    hours: "18:00 – 23:00",
    tags: ["dining", "tasting menu"],
    featured: false,
  },
  {
    id: "p15",
    name: "The Barista Yard",
    slug: "the-barista-yard",
    logoText: "BY",
    coverImage: images.cafes2,
    category: "cafes",
    location: "Galle",
    district: "Galle",
    description: "A sunlit courtyard café serving brunch and cold brew.",
    discount: 10,
    offerTitle: "10% off brunch",
    offerDescription: "Enjoy 10% off brunch and beverages.",
    hours: "08:00 – 18:00",
    tags: ["coffee", "brunch", "galle"],
    featured: false,
  },
  {
    id: "p16",
    name: "Palm Shore Escapes",
    slug: "palm-shore-escapes",
    logoText: "PS",
    coverImage: images.beach,
    category: "experiences",
    location: "Trincomalee",
    district: "Trincomalee",
    description: "Snorkelling, sunset sails and coastal day trips on the east coast.",
    discount: 12,
    offerTitle: "12% off day trips",
    offerDescription: "Enjoy 12% off day trips and sailing experiences.",
    hours: "07:00 – 17:00",
    tags: ["adventure", "beach"],
    featured: false,
  },
];

/** Illustrative sample data. Replace with Supabase / API queries later. */
export const partners: Partner[] = seeds.map(({ hours, ...s }) => ({
  ...s,
  terms: baseTerms,
  openingHours: daily(hours),
  active: true,
}));

export const activePartners = () => partners.filter((p) => p.active);
export const getPartner = (slug: string) => activePartners().find((p) => p.slug === slug);
export const featuredPartners = () => activePartners().filter((p) => p.featured);
export const partnersByCategory = (slug: string) =>
  activePartners().filter((p) => p.category === slug);
export const similarPartners = (p: Partner, n = 3) => {
  const others = activePartners().filter((x) => x.id !== p.id);
  return [
    ...others.filter((x) => x.category === p.category),
    ...others.filter((x) => x.category !== p.category),
  ].slice(0, n);
};
export const districts = () => Array.from(new Set(activePartners().map((p) => p.district))).sort();
