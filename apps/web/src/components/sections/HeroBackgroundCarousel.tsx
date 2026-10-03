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

export const HERO_SLIDES: HeroSlide[] = [
  {
    id: "cape-weligama",
    image: images.hero,
    shortTitle: "Cape Weligama",
    title: "Cape Weligama Resort",
    region: "Southern Coast",
    category: "Cliffside Luxury Villa",
    highlight: "20% off ocean suites & private dining",
  },
  {
    id: "tea-trails",
    image: images.experiences,
    shortTitle: "Tea Trails",
    title: "Ceylon Tea Trails",
    region: "Central Highlands",
    category: "Highland Planter Estates",
    highlight: "Exclusive bungalow tasting menus",
  },
  {
    id: "galle-face",
    image: images.hotels2,
    shortTitle: "Galle Face",
    title: "Galle Face Heritage",
    region: "Colombo Fort",
    category: "Colonial Oceanfront Icon",
    highlight: "15% off seaside veranda dining",
  },
  {
    id: "gallery-cafe",
    image: images.restaurants2,
    shortTitle: "The Gallery Café",
    title: "Paradise Road Gallery Café",
    region: "Colombo 03",
    category: "Gourmet Courtyard Dining",
    highlight: "Complimentary dessert & 15% off",
  },
  {
    id: "santani",
    image: images.spas,
    shortTitle: "Santani Spa",
    title: "Santani Wellness Pavilion",
    region: "Kandy Foothills",
    category: "Ayurvedic Sanctuary",
    highlight: "25% off holistic wellness retreats",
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

export function HeroCarouselProvider({ children }: { children: ReactNode }) {
  const [currentIndex, setCurrentIndex] = useState(0);
  const [isPaused, setIsPaused] = useState(false);
  const [progress, setProgress] = useState(0);
  const prefersReduced = useReducedMotion();

  const nextSlide = useCallback(() => {
    setCurrentIndex((prev) => (prev + 1) % HERO_SLIDES.length);
    setProgress(0);
  }, []);

  const prevSlide = useCallback(() => {
    setCurrentIndex((prev) => (prev - 1 + HERO_SLIDES.length) % HERO_SLIDES.length);
    setProgress(0);
  }, []);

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
        slides: HERO_SLIDES,
        currentIndex,
        currentSlide: HERO_SLIDES[currentIndex],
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

      {/* Primary Left-to-Right Obsidian Scrim (ensures text readability while keeping right photo vivid) */}
      <div className="absolute inset-0 bg-gradient-to-r from-[#050505]/30 via-transparent to-transparent max-lg:from-[#050505]/20" />

      {/* Top Vignette for Navbar Integration */}
      <div className="absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-[#050505]/25 to-transparent" />

      {/* Bottom Vignette for seamless blend into Facts strip */}
      <div className="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-[#050505]/35 to-transparent" />

      {/* Ambient Gold Radial Lights */}
      <div className="absolute inset-0 bg-[radial-gradient(ellipse_60%_50%_at_75%_35%,rgba(212,175,55,0.22),transparent_70%),radial-gradient(ellipse_50%_50%_at_15%_85%,rgba(212,175,55,0.14),transparent_70%)]" />

      {/* Floating Gold Particles */}
      <LuxuryParticles quantity={30} className="opacity-80" />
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
