"use client";

import Image from "next/image";
import { createContext, useContext, useCallback, useEffect, useState, type ReactNode } from "react";
import { AnimatePresence, motion, useReducedMotion } from "motion/react";
import { ChevronLeft, ChevronRight, MapPin } from "lucide-react";
import { images } from "@/lib/images";
import { LuxuryParticles } from "@/components/ui/LuxuryParticles";

export interface HeroSlide {
  id: string;
  image: string;
  shortTitle: string;
  title: string;
  region: string;
  category: string;
  highlight: string;
}

/**
 * Lifestyle photography captions. Deliberately generic: no business names and no
 * discount figures, because these slides are decoration, not offers. Real partners
 * and their benefits come from the API further down the page.
 */
export const HERO_SLIDES: HeroSlide[] = [
  {
    id: "southern-coast",
    image: images.heroSlides.southernCoast,
    shortTitle: "Southern coast",
    title: "Clifftop stays above the ocean",
    region: "Southern Coast",
    category: "Coastal villas",
    highlight: "Where the island meets the sea",
  },
  {
    id: "tea-country",
    image: images.heroSlides.teaCountry,
    shortTitle: "Tea country",
    title: "Misty trails through tea country",
    region: "Central Highlands",
    category: "Highland estates",
    highlight: "Slow mornings in the hills",
  },
  {
    id: "colombo-fort",
    image: images.heroSlides.colomboFort,
    shortTitle: "Colombo Fort",
    title: "Colonial terraces by the sea",
    region: "Colombo",
    category: "Heritage hospitality",
    highlight: "A century of seafront hospitality",
  },
  {
    id: "colombo-dining",
    image: images.heroSlides.fineDining,
    shortTitle: "Fine dining",
    title: "Candlelit tables, island flavours",
    region: "Colombo",
    category: "Dining",
    highlight: "Tasting menus and courtyard dinners",
  },
  {
    id: "ayurveda",
    image: images.heroSlides.ayurveda,
    shortTitle: "Ayurveda",
    title: "Quiet pavilions to reset",
    region: "Kandy & Galle",
    category: "Wellness",
    highlight: "Herbal rituals and stillness",
  },
];
const AUTOPLAY_INTERVAL = 6500; // 6.5s per slide

interface CarouselContextType {
  slides: HeroSlide[];
  currentIndex: number;
  currentSlide: HeroSlide;
  nextSlide: () => void;
  prevSlide: () => void;
  goToSlide: (index: number) => void;
  isPaused: boolean;
  setIsPaused: (val: boolean) => void;
  progress: number;
}

const CarouselContext = createContext<CarouselContextType | null>(null);

export function useHeroCarousel() {
  const ctx = useContext(CarouselContext);
  if (!ctx) throw new Error("useHeroCarousel must be used inside HeroCarouselProvider");
  return ctx;
}

export function HeroCarouselProvider({
  children,
  slides: given,
}: {
  children: ReactNode;
  /** Replaces the default photography (organization websites). */
  slides?: HeroSlide[];
}) {
  const slides = given && given.length > 0 ? given : HERO_SLIDES;
  const count = slides.length;
  const [currentIndex, setCurrentIndex] = useState(0);
  const [isPaused, setIsPaused] = useState(false);
  const [progress, setProgress] = useState(0);
  const prefersReduced = useReducedMotion();

  const nextSlide = useCallback(() => {
    setCurrentIndex((prev) => (prev + 1) % count);
    setProgress(0);
  }, [count]);

  const prevSlide = useCallback(() => {
    setCurrentIndex((prev) => (prev - 1 + count) % count);
    setProgress(0);
  }, [count]);

  const goToSlide = useCallback((index: number) => {
    setCurrentIndex(index);
    setProgress(0);
  }, []);

  useEffect(() => {
    if (isPaused || prefersReduced) return;

    const intervalMs = 50;
    const step = (intervalMs / AUTOPLAY_INTERVAL) * 100;

    const timer = setInterval(() => {
      setProgress((prev) => {
        if (prev >= 100) {
          nextSlide();
          return 0;
        }
        return prev + step;
      });
    }, intervalMs);

    return () => clearInterval(timer);
  }, [isPaused, prefersReduced, nextSlide]);

  return (
    <CarouselContext.Provider
      value={{
        slides,
        currentIndex,
        currentSlide: slides[currentIndex % count],
        nextSlide,
        prevSlide,
        goToSlide,
        isPaused,
        setIsPaused,
        progress,
      }}
    >
      {children}
    </CarouselContext.Provider>
  );
}

/** Cinematic Dark Luxury Background Slider */
export function HeroBackgroundLayer() {
  const { currentSlide } = useHeroCarousel();
  const prefersReduced = useReducedMotion();

  return (
    <div
      aria-hidden="true"
      className="pointer-events-none absolute inset-0 -z-10 overflow-hidden select-none bg-[#050505]"
    >
      {/* Background Image with Slow Smooth Ken Burns and Cross-Fade */}
      <AnimatePresence mode="popLayout">
        <motion.div
          key={currentSlide.id}
          initial={prefersReduced ? { opacity: 0 } : { opacity: 0, scale: 1.08 }}
          animate={{ opacity: 1, scale: 1 }}
          exit={{ opacity: 0 }}
          transition={{
            duration: 1.8,
            ease: [0.16, 1, 0.3, 1],
          }}
          className="absolute inset-0 size-full"
        >
          <Image
            src={currentSlide.image}
            alt=""
            fill
            priority
            sizes="100vw"
            quality={92}
            className="object-cover object-center"
          />
        </motion.div>
      </AnimatePresence>

      {/* Primary Left-to-Right Obsidian Scrim for text clarity and background depth */}
      {/* Light: the photograph stays visible; the text carries its own drop shadow. */}
      <div className="absolute inset-0 bg-gradient-to-r from-[#030303]/55 via-[#050505]/20 to-transparent" />

      {/* Top Vignette for Navbar Integration */}
      <div className="absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-black/80 via-black/40 to-transparent" />

      {/* Bottom Vignette for seamless blend into Facts strip */}
      <div className="absolute inset-x-0 bottom-0 h-44 bg-gradient-to-t from-black via-black/60 to-transparent" />

      {/* Ambient Subtle Radial Light */}
      <div className="absolute inset-0 bg-[radial-gradient(ellipse_60%_50%_at_75%_35%,rgba(223,183,74,0.06),transparent_70%)]" />

      {/* Floating Gold Particles */}
      <LuxuryParticles quantity={25} className="opacity-40" />
    </div>
  );
}

/** Minimal slide navigator: counter, segmented progress, arrows */
export function HeroSlideNav({ className = "" }: { className?: string }) {
  const { slides, currentIndex, nextSlide, prevSlide, goToSlide, setIsPaused, progress } =
    useHeroCarousel();

  return (
    <div
      onMouseEnter={() => setIsPaused(true)}
      onMouseLeave={() => setIsPaused(false)}
      role="region"
      aria-label="Hero destination controls"
      className={`flex items-center gap-5 ${className}`}
    >
      <p className="font-serif text-sm tabular-nums text-white/80">
        <span className="text-xl text-gold-light">0{currentIndex + 1}</span>
        <span className="mx-1.5 text-white/30">/</span>0{slides.length}
      </p>

      <div className="flex flex-1 items-center gap-2 sm:max-w-xs">
        {slides.map((slide, i) => (
          <button
            key={slide.id}
            type="button"
            onClick={() => goToSlide(i)}
            aria-label={`Show ${slide.shortTitle}`}
            className="group flex-1 py-3"
          >
            <span className="relative block h-px w-full overflow-hidden bg-white/20 group-hover:bg-white/40">
              <span
                className="absolute inset-y-0 left-0 bg-gold-light"
                style={{
                  width: i < currentIndex ? "100%" : i === currentIndex ? `${progress}%` : "0%",
                }}
              />
            </span>
          </button>
        ))}
      </div>

      <div className="flex items-center gap-2">
        <button
          type="button"
          onClick={prevSlide}
          aria-label="Previous destination"
          className="flex size-10 items-center justify-center rounded-full border border-white/20 text-white/80 transition hover:border-gold hover:text-gold-light"
        >
          <ChevronLeft className="size-4" />
        </button>
        <button
          type="button"
          onClick={nextSlide}
          aria-label="Next destination"
          className="flex size-10 items-center justify-center rounded-full border border-white/20 text-white/80 transition hover:border-gold hover:text-gold-light"
        >
          <ChevronRight className="size-4" />
        </button>
      </div>
    </div>
  );
}

/** Floating destination offer chip tied to the active slide */
export function HeroDestinationChip({ className = "" }: { className?: string }) {
  const { currentSlide } = useHeroCarousel();

  return (
    <div
      className={`rounded-2xl border border-white/15 bg-black/45 p-4 backdrop-blur-xl ${className}`}
    >
      <AnimatePresence mode="wait">
        <motion.div
          key={currentSlide.id}
          initial={{ opacity: 0, y: 8 }}
          animate={{ opacity: 1, y: 0 }}
          exit={{ opacity: 0, y: -8 }}
          transition={{ duration: 0.4 }}
        >
          <p className="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.25em] text-gold-light">
            <MapPin className="size-3" />
            {currentSlide.region}
          </p>
          <p className="mt-1.5 font-serif text-lg leading-tight text-white">{currentSlide.title}</p>
          <p className="mt-1 text-xs text-white/70">{currentSlide.highlight}</p>
        </motion.div>
      </AnimatePresence>
    </div>
  );
}
