"use client";

import { useEffect, useRef, useState, useCallback } from "react";
import * as THREE from "three";
import { RotateCw } from "lucide-react";
import { images } from "@/lib/images";

type Props = {
  holderName?: string;
  tierLabel?: string;
  membershipNo?: string;
  className?: string;
  candidateMode?: boolean;
  flippable?: boolean;
  showFlipHint?: boolean;
};

/**
 * Creates a rounded rectangle THREE.Shape with beveled corners.
 */
function createCardShape(width: number, height: number, radius: number): THREE.Shape {
  const shape = new THREE.Shape();
  const x = -width / 2;
  const y = -height / 2;

  shape.moveTo(x + radius, y);
  shape.lineTo(x + width - radius, y);
  shape.quadraticCurveTo(x + width, y, x + width, y + radius);
  shape.lineTo(x + width, y + height - radius);
  shape.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
  shape.lineTo(x + radius, y + height);
  shape.quadraticCurveTo(x, y + height, x, y + height - radius);
  shape.lineTo(x, y + radius);
  shape.quadraticCurveTo(x, y, x + radius, y);

  return shape;
}

export function ThreeCardCanvas({
  holderName,
  tierLabel = "SIGNATURE BLACK",
  membershipNo = "CR · 2026 · VIP · 8842",
  className = "",
  candidateMode = false,
  flippable = true,
  showFlipHint = true,
}: Props) {
  const containerRef = useRef<HTMLDivElement>(null);
  const [flipped, setFlipped] = useState(false);
  const flippedRef = useRef(flipped);

  useEffect(() => {
    flippedRef.current = flipped;
  }, [flipped]);

  const displayName = holderName?.trim()
    ? holderName.trim().toUpperCase()
    : candidateMode
      ? "YOUR NAME HERE"
      : "HONOURED MEMBER";

  // References for live 3D updates
  const cardMeshRef = useRef<THREE.Group | null>(null);
  const frontCanvasRef = useRef<HTMLCanvasElement | null>(null);
  const frontTextureRef = useRef<THREE.CanvasTexture | null>(null);
  const backCanvasRef = useRef<HTMLCanvasElement | null>(null);
  const backTextureRef = useRef<THREE.CanvasTexture | null>(null);
  const targetRotation = useRef({ x: 0, y: 0, z: 0 });
  const currentRotation = useRef({ x: 0, y: 0, z: 0 });
  const pointLightRef = useRef<THREE.PointLight | null>(null);
  const frontImgRef = useRef<HTMLImageElement | null>(null);
  const backImgRef = useRef<HTMLImageElement | null>(null);

  // Redraw the front canvas texture whenever displayName, tier, or memberNo changes
  const updateFrontTexture = useCallback(() => {
    const canvas = frontCanvasRef.current;
    const img = frontImgRef.current;
    if (!canvas || !img || !img.complete) return;

    const ctx = canvas.getContext("2d");
    if (!ctx) return;

    const w = canvas.width;
    const h = canvas.height;

    // Clear and draw base card image
    ctx.clearRect(0, 0, w, h);
    ctx.drawImage(img, 0, 0, w, h);

    // Subtle dark vignette gradient over the bottom
    const grad = ctx.createLinearGradient(0, h * 0.55, 0, h);
    grad.addColorStop(0, "rgba(0,0,0,0)");
    grad.addColorStop(1, "rgba(0,0,0,0.85)");
    ctx.fillStyle = grad;
    ctx.fillRect(0, h * 0.5, w, h * 0.5);

    // Gold hairline border inside canvas
    ctx.strokeStyle = "rgba(223, 183, 74, 0.4)";
    ctx.lineWidth = 4;
    ctx.strokeRect(16, 16, w - 32, h - 32);

    // Top Right: Tier badge pill
    ctx.save();
    ctx.fillStyle = "rgba(10, 10, 12, 0.75)";
    ctx.strokeStyle = "rgba(223, 183, 74, 0.5)";
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.roundRect(w - 240, 30, 200, 42, 21);
    ctx.fill();
    ctx.stroke();

    ctx.fillStyle = "#f5dc8e";
    ctx.font = "bold 15px 'Cinzel', serif";
    ctx.textAlign = "center";
    ctx.letterSpacing = "2px";
    ctx.fillText(tierLabel, w - 140, 57);
    ctx.restore();

    // Bottom Left: Cardholder label & Name
    ctx.save();
    ctx.fillStyle = "rgba(180, 180, 180, 0.75)";
    ctx.font = "bold 13px system-ui, sans-serif";
    ctx.letterSpacing = "3px";
    ctx.fillText("CARDHOLDER", 40, h - 70);

    // Embossed gold name
    ctx.shadowColor = "rgba(0,0,0,0.9)";
    ctx.shadowBlur = 8;
    ctx.shadowOffsetX = 2;
    ctx.shadowOffsetY = 3;
    ctx.fillStyle = "#f5dc8e";
    ctx.font = "bold 26px 'Cinzel', serif";
    ctx.letterSpacing = "2px";
    ctx.fillText(displayName, 40, h - 35);
    ctx.restore();

    // Bottom Right: Card ID
    ctx.save();
    ctx.fillStyle = "rgba(180, 180, 180, 0.75)";
    ctx.font = "bold 13px system-ui, sans-serif";
    ctx.textAlign = "right";
    ctx.letterSpacing = "2px";
    ctx.fillText("MEMBER ID", w - 40, h - 70);

    ctx.fillStyle = "#ffffff";
    ctx.font = "16px monospace";
    ctx.textAlign = "right";
    ctx.fillText(membershipNo, w - 40, h - 38);
    ctx.restore();

    if (frontTextureRef.current) {
      frontTextureRef.current.needsUpdate = true;
    }
  }, [displayName, tierLabel, membershipNo]);

  // Redraw back canvas texture
  const updateBackTexture = useCallback(() => {
    const canvas = backCanvasRef.current;
    const img = backImgRef.current;
    if (!canvas || !img || !img.complete) return;

    const ctx = canvas.getContext("2d");
    if (!ctx) return;

    const w = canvas.width;
    const h = canvas.height;

    ctx.clearRect(0, 0, w, h);
    ctx.drawImage(img, 0, 0, w, h);

    // Top Right: Authorized passholder
    ctx.save();
    ctx.fillStyle = "rgba(223, 183, 74, 0.9)";
    ctx.font = "bold 13px 'Cinzel', serif";
    ctx.letterSpacing = "2px";
    ctx.fillText("AUTHORIZED PASSHOLDER", 50, h - 75);

    ctx.fillStyle = "#ffffff";
    ctx.font = "bold 20px 'Cinzel', serif";
    ctx.fillText(displayName, 50, h - 45);
    ctx.restore();

    if (backTextureRef.current) {
      backTextureRef.current.needsUpdate = true;
    }
  }, [displayName]);

  useEffect(() => {
    updateFrontTexture();
    updateBackTexture();
  }, [updateFrontTexture, updateBackTexture]);

  useEffect(() => {
    const container = containerRef.current;
    if (!container) return;

    const width = container.clientWidth || 460;
    const height = Math.round(width * 0.63);

    // 1. Scene setup
    const scene = new THREE.Scene();

    // 2. Camera setup
    const camera = new THREE.PerspectiveCamera(36, width / height, 0.1, 100);
    camera.position.set(0, 0, 4.8);

    // 3. Renderer setup
    const renderer = new THREE.WebGLRenderer({
      antialias: true,
      alpha: true,
      powerPreference: "high-performance",
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(width, height);
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    container.replaceChildren(renderer.domElement);

    // 4. Create Canvases for Front & Back
    const frontCanvas = document.createElement("canvas");
    frontCanvas.width = 1024;
    frontCanvas.height = 646;
    frontCanvasRef.current = frontCanvas;

    const backCanvas = document.createElement("canvas");
    backCanvas.width = 1024;
    backCanvas.height = 646;
    backCanvasRef.current = backCanvas;

    const frontTexture = new THREE.CanvasTexture(frontCanvas);
    frontTexture.colorSpace = THREE.SRGBColorSpace;
    frontTexture.anisotropy = 8;
    frontTextureRef.current = frontTexture;

    const backTexture = new THREE.CanvasTexture(backCanvas);
    backTexture.colorSpace = THREE.SRGBColorSpace;
    backTexture.anisotropy = 8;
    backTextureRef.current = backTexture;

    // Load Base Card Images
    const frontImg = new window.Image();
    frontImg.crossOrigin = "anonymous";
    frontImg.src = images.brand.cardFront;
    frontImgRef.current = frontImg;
    frontImg.onload = () => updateFrontTexture();

    const backImg = new window.Image();
    backImg.crossOrigin = "anonymous";
    backImg.src = images.brand.cardBack;
    backImgRef.current = backImg;
    backImg.onload = () => updateBackTexture();

    // 5. Materials
    const goldRimMaterial = new THREE.MeshStandardMaterial({
      color: 0xe5b842,
      metalness: 0.95,
      roughness: 0.22,
    });

    const frontMaterial = new THREE.MeshStandardMaterial({
      map: frontTexture,
      metalness: 0.75,
      roughness: 0.32,
    });

    const backMaterial = new THREE.MeshStandardMaterial({
      map: backTexture,
      metalness: 0.75,
      roughness: 0.32,
    });

    // 6. Geometry: Beveled Rounded Luxury Card Slab
    const cardW = 3.25;
    const cardH = 2.05;
    const cardDepth = 0.035;
    const radius = 0.12;

    const shape = createCardShape(cardW, cardH, radius);
    const extrudeSettings: THREE.ExtrudeGeometryOptions = {
      depth: cardDepth,
      bevelEnabled: true,
      bevelSegments: 4,
      steps: 1,
      bevelSize: 0.015,
      bevelThickness: 0.012,
    };

    const geometry = new THREE.ExtrudeGeometry(shape, extrudeSettings);
    geometry.center();

    // 3D Card Group
    const cardGroup = new THREE.Group();

    // The metal body slab
    const bodyMesh = new THREE.Mesh(geometry, goldRimMaterial);
    cardGroup.add(bodyMesh);

    // Front Face Plane (slightly offset forward)
    const frontPlaneGeo = new THREE.PlaneGeometry(cardW - 0.04, cardH - 0.04);
    const frontMesh = new THREE.Mesh(frontPlaneGeo, frontMaterial);
    frontMesh.position.z = cardDepth / 2 + 0.013;
    cardGroup.add(frontMesh);

    // Back Face Plane (slightly offset backward, rotated 180)
    const backPlaneGeo = new THREE.PlaneGeometry(cardW - 0.04, cardH - 0.04);
    const backMesh = new THREE.Mesh(backPlaneGeo, backMaterial);
    backMesh.position.z = -cardDepth / 2 - 0.013;
    backMesh.rotation.y = Math.PI;
    cardGroup.add(backMesh);

    scene.add(cardGroup);
    cardMeshRef.current = cardGroup;

    // 7. Dynamic Lighting
    const ambientLight = new THREE.AmbientLight(0xffffff, 0.9);
    scene.add(ambientLight);

    const dirLight = new THREE.DirectionalLight(0xffecd0, 2.0);
    dirLight.position.set(3, 4, 4);
    scene.add(dirLight);

    const rimLight = new THREE.DirectionalLight(0x80b0ff, 1.2);
    rimLight.position.set(-4, -2, -3);
    scene.add(rimLight);

    // Dynamic Golden Cursor Point Light
    const pointLight = new THREE.PointLight(0xffdf80, 2.5, 6);
    pointLight.position.set(0, 0, 1.5);
    scene.add(pointLight);
    pointLightRef.current = pointLight;

    // 8. Interactive Pointer Controls
    let isHovered = false;

    const onPointerMove = (e: MouseEvent) => {
      const rect = container.getBoundingClientRect();
      const nx = ((e.clientX - rect.left) / rect.width) * 2 - 1;
      const ny = -(((e.clientY - rect.top) / rect.height) * 2 - 1);

      // Target rotation in radians (-14 to +14 deg)
      const baseFlip = flippedRef.current ? Math.PI : 0;
      targetRotation.current.y = baseFlip + nx * 0.28;
      targetRotation.current.x = -ny * 0.24;

      // Move specular point light with pointer
      if (pointLightRef.current) {
        pointLightRef.current.position.set(nx * 2.2, ny * 1.5, 1.6);
      }
    };

    const onPointerEnter = () => {
      isHovered = true;
    };

    const onPointerLeave = () => {
      isHovered = false;
      const baseFlip = flippedRef.current ? Math.PI : 0;
      targetRotation.current.x = 0;
      targetRotation.current.y = baseFlip;
      if (pointLightRef.current) {
        pointLightRef.current.position.set(0, 0, 1.6);
      }
    };

    container.addEventListener("mousemove", onPointerMove);
    container.addEventListener("mouseenter", onPointerEnter);
    container.addEventListener("mouseleave", onPointerLeave);

    // 9. Resize Handling
    const handleResize = () => {
      if (!container) return;
      const nw = container.clientWidth || 460;
      const nh = Math.round(nw * 0.63);
      camera.aspect = nw / nh;
      camera.updateProjectionMatrix();
      renderer.setSize(nw, nh);
    };

    window.addEventListener("resize", handleResize);

    // 10. Animation Loop
    let animId: number;
    const startTime = performance.now();

    const animate = () => {
      animId = requestAnimationFrame(animate);
      const elapsedTime = (performance.now() - startTime) * 0.001;

      // Idle floating bob when not hovered
      if (!isHovered) {
        const floatY = Math.sin(elapsedTime * 1.8) * 0.05;
        const floatRot = Math.cos(elapsedTime * 1.4) * 0.04;
        cardGroup.position.y = floatY;
        const baseFlip = flippedRef.current ? Math.PI : 0;
        targetRotation.current.y = baseFlip + floatRot;
      } else {
        cardGroup.position.y = 0;
      }

      // Smooth lerp rotation toward target
      const ease = 0.08;
      currentRotation.current.x += (targetRotation.current.x - currentRotation.current.x) * ease;
      currentRotation.current.y += (targetRotation.current.y - currentRotation.current.y) * ease;

      cardGroup.rotation.x = currentRotation.current.x;
      cardGroup.rotation.y = currentRotation.current.y;

      renderer.render(scene, camera);
    };

    animate();

    // 11. Cleanup
    return () => {
      cancelAnimationFrame(animId);
      window.removeEventListener("resize", handleResize);
      container.removeEventListener("mousemove", onPointerMove);
      container.removeEventListener("mouseenter", onPointerEnter);
      container.removeEventListener("mouseleave", onPointerLeave);
      geometry.dispose();
      goldRimMaterial.dispose();
      frontMaterial.dispose();
      backMaterial.dispose();
      frontTexture.dispose();
      backTexture.dispose();
      renderer.dispose();
      container.replaceChildren();
    };
  }, [updateFrontTexture, updateBackTexture]);

  const toggleFlip = () => {
    setFlipped((f) => !f);
  };

  return (
    <div className={`relative mx-auto w-full max-w-[480px] select-none ${className}`}>
      {/* 3D WebGL Canvas Container */}
      <div
        ref={containerRef}
        onClick={flippable ? toggleFlip : undefined}
        role="button"
        tabIndex={0}
        aria-label="3D Interactive Membership Card. Click to flip."
        className="relative aspect-[1.586/1] w-full cursor-grab active:cursor-grabbing rounded-3xl"
      />

      {/* Tactile Flip Hint Button */}
      {flippable && showFlipHint && (
        <div className="mt-3 flex items-center justify-center">
          <button
            type="button"
            onClick={toggleFlip}
            className="group inline-flex items-center gap-2 rounded-full border border-white/10 bg-black/70 px-4 py-1.5 text-xs text-neutral-400 backdrop-blur-md transition-all duration-300 hover:border-gold/50 hover:bg-gold/10 hover:text-gold-light"
          >
            <RotateCw className="size-3 text-gold transition-transform duration-500 group-hover:rotate-180" />
            <span className="tracking-widest uppercase text-[10px] font-medium font-cinzel">
              {flipped ? "Show Card Front" : "Tap or Click to 3D Flip (QR Pass)"}
            </span>
          </button>
        </div>
      )}
    </div>
  );
}
