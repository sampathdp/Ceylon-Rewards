export const site = {
  name: "Ceylon Rewards",
  url: process.env.NEXT_PUBLIC_SITE_URL || "https://ceylonrewards.com",
  tagline: "Discover. Belong. Enjoy.",
  description:
    "One membership. Exclusive privileges across Sri Lanka's finest restaurants, hotels, spas, salons and more.",
  email: process.env.NEXT_PUBLIC_CONTACT_EMAIL || "",
  phone: process.env.NEXT_PUBLIC_CONTACT_PHONE || "",
  address: process.env.NEXT_PUBLIC_CONTACT_ADDRESS || "",
  nav: [
    { href: "/partners", label: "Partners" },
    { href: "/offers", label: "Offers" },
    { href: "/membership", label: "Membership" },
    { href: "/how-it-works", label: "How it works" },
    { href: "/about", label: "About" },
  ],
  social: [
    { name: "Instagram", href: process.env.NEXT_PUBLIC_INSTAGRAM_URL || "" },
    { name: "Facebook", href: process.env.NEXT_PUBLIC_FACEBOOK_URL || "" },
    { name: "YouTube", href: process.env.NEXT_PUBLIC_YOUTUBE_URL || "" },
    { name: "LinkedIn", href: process.env.NEXT_PUBLIC_LINKEDIN_URL || "" },
  ].filter((link) => /^https:\/\//.test(link.href)),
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
