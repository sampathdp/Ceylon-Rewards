import { images } from "@/lib/images";

export type Category = {
  slug: string;
  name: string;
  tagline: string;
  description: string;
  image: string;
  /** Editorial grid shape on the homepage */
  shape: "landscape" | "portrait" | "square";
};

export const categories: Category[] = [
  {
    slug: "restaurants",
    name: "Restaurants",
    tagline: "Great food. Greater moments.",
    description: "Tables worth booking, from Colombo's dining rooms to Galle's fort-side kitchens.",
    image: images.restaurants,
    shape: "landscape",
  },
  {
    slug: "hotels",
    name: "Hotels",
    tagline: "Stay somewhere worth remembering.",
    description: "Boutique stays and heritage hotels with privileges reserved for members.",
    image: images.hotels,
    shape: "portrait",
  },
  {
    slug: "spas",
    name: "Spas",
    tagline: "Take time for you.",
    description: "Ayurvedic rituals and quiet retreats to reset.",
    image: images.spas,
    shape: "square",
  },
  {
    slug: "salons",
    name: "Salons",
    tagline: "Look good. Feel even better.",
    description: "Hair, beauty and grooming from the island's most trusted names.",
    image: images.salons,
    shape: "square",
  },
  {
    slug: "cafes",
    name: "Cafés",
    tagline: "Slow mornings, better coffee.",
    description: "Specialty coffee and pastry counters worth the detour.",
    image: images.cafes,
    shape: "portrait",
  },
  {
    slug: "shopping",
    name: "Shopping",
    tagline: "Your favourites for less.",
    description: "Fashion, jewellery and home pieces from leading boutiques.",
    image: images.shopping,
    shape: "landscape",
  },
  {
    slug: "experiences",
    name: "Experiences",
    tagline: "Leave the usual behind.",
    description: "Weekend escapes, adventures and journeys across the island.",
    image: images.experiences,
    shape: "landscape",
  },
  {
    slug: "entertainment",
    name: "Entertainment",
    tagline: "Evenings, elevated.",
    description: "Lounges, live music and nights out.",
    image: images.entertainment,
    shape: "square",
  },
];

export const getCategory = (slug: string) => categories.find((c) => c.slug === slug);
