export const site = {
  name: "Ceylon Rewards",
  url: process.env.NEXT_PUBLIC_SITE_URL ?? "https://ceylonrewards.com",
  tagline: "Discover. Belong. Enjoy.",
  description:
    "One membership. Exclusive privileges across Sri Lanka's finest restaurants, hotels, spas, salons and more.",
  email: "hello@ceylonrewards.lk",
  phone: "+94 11 000 0000",
  nav: [
    { href: "/partners", label: "Partners" },
    { href: "/offers", label: "Offers" },
    { href: "/membership", label: "Membership" },
    { href: "/how-it-works", label: "How it works" },
    { href: "/about", label: "About" },
  ],
  social: [
    { name: "Instagram", href: "https://instagram.com" },
    { name: "Facebook", href: "https://facebook.com" },
    { name: "YouTube", href: "https://youtube.com" },
    { name: "LinkedIn", href: "https://linkedin.com" },
  ],
  /** Standard terms shown on every partner page; partner-specific conditions come from the partner's own benefit text. */
  memberTerms: [
    "Present your Ceylon Rewards card or QR code before requesting the bill.",
    "The privilege applies to the member and a valid, active card only.",
    "Cannot be combined with other promotions unless the partner states otherwise.",
    "Partners may amend their offers; the details shown here are kept up to date by the partner.",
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
