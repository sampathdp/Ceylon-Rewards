export const site = {
  name: "Ceylon Rewards",
  url: process.env.NEXT_PUBLIC_SITE_URL ?? "https://ceylonrewards.com",
  tagline: "Discover. Belong. Enjoy.",
  description:
    "One membership. Exclusive privileges across Sri Lanka's finest restaurants, hotels, spas, salons and more.",
  email: "hello@ceylonrewards.lk",
  phone: "+94 11 000 0000",
  /** Illustrative until pricing is confirmed */
  membership: { price: "LKR 5,000", months: 12 },
  stats: [
    { value: "500+", label: "Partner locations" },
    { value: "12", unit: "Months", label: "Membership" },
    { value: "50+", label: "Exclusive offers" },
    { value: "All", unit: "Across", label: "Sri Lanka" },
  ],
  nav: [
    { href: "/partners", label: "Discover" },
    { href: "/partners", label: "Partners" },
    { href: "/offers", label: "Offers" },
    { href: "/membership", label: "Membership" },
    { href: "/about", label: "About" },
  ],
  social: [
    { name: "Instagram", href: "https://instagram.com" },
    { name: "Facebook", href: "https://facebook.com" },
    { name: "YouTube", href: "https://youtube.com" },
    { name: "LinkedIn", href: "https://linkedin.com" },
  ],
  faqs: [
    {
      q: "How does my membership work?",
      a: "Purchase a card, then present it or its QR code at any participating partner to unlock the member benefit.",
    },
    {
      q: "How long is my membership valid?",
      a: "Each membership is valid for 12 months from activation.",
    },
    {
      q: "Can I use offers more than once?",
      a: "Yes. Unless a partner states otherwise, offers can be enjoyed on every visit during your membership.",
    },
    {
      q: "How is my membership verified?",
      a: "Partners scan the QR code on your card. It confirms your membership instantly.",
    },
    {
      q: "How often are partners added?",
      a: "New partners join regularly. Browse the Partners page for the latest additions.",
    },
  ],
};
