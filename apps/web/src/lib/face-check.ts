import type { FaceLandmarker, HandLandmarker } from "@mediapipe/tasks-vision";

export type SelfieCheck = { ok: true } | { ok: false; reason: string };

type Detectors = { face: FaceLandmarker; hand: HandLandmarker };

let detectors: Promise<Detectors> | null = null;

// Self-hosted (public/mediapipe) so verification doesn't depend on a third-party CDN.
function load(): Promise<Detectors> {
  detectors ??= (async () => {
    const { FaceLandmarker, HandLandmarker, FilesetResolver } =
      await import("@mediapipe/tasks-vision");
    const fileset = await FilesetResolver.forVisionTasks("/mediapipe/wasm");
    const [face, hand] = await Promise.all([
      FaceLandmarker.createFromOptions(fileset, {
        baseOptions: { modelAssetPath: "/mediapipe/models/face_landmarker.task" },
        runningMode: "IMAGE",
        numFaces: 2,
      }),
      HandLandmarker.createFromOptions(fileset, {
        baseOptions: { modelAssetPath: "/mediapipe/models/hand_landmarker.task" },
        runningMode: "IMAGE",
        numHands: 2,
      }),
    ]);
    return { face, hand };
  })().catch((e) => {
    detectors = null; // allow a retry
    throw e;
  });
  return detectors;
}

/** Start downloading the models early so the check is instant at capture time. */
export function preloadFaceCheck() {
  void load().catch(() => {});
}

/**
 * Rejects selfies where the face is missing, partly out of frame, too small,
 * or covered by a hand. Works on normalised (0–1) landmark coordinates.
 */
export async function checkSelfie(image: HTMLCanvasElement): Promise<SelfieCheck> {
  let d: Detectors;
  try {
    d = await load();
  } catch {
    return {
      ok: false,
      reason: "Could not check your photo. Check your connection and try again.",
    };
  }

  const faces = d.face.detect(image).faceLandmarks;
  if (faces.length === 0)
    return { ok: false, reason: "No face found. Face the camera in good light." };
  if (faces.length > 1) return { ok: false, reason: "Only one face should be in the photo." };

  const pts = faces[0];
  const xs = pts.map((p) => p.x);
  const ys = pts.map((p) => p.y);
  const box = {
    x0: Math.min(...xs),
    x1: Math.max(...xs),
    y0: Math.min(...ys),
    y1: Math.max(...ys),
  };
  const w = box.x1 - box.x0;
  const h = box.y1 - box.y0;

  const margin = 0.02;
  if (box.x0 < margin || box.y0 < margin || box.x1 > 1 - margin || box.y1 > 1 - margin) {
    return { ok: false, reason: "Your whole face must be inside the frame." };
  }
  if (w < 0.3 || h < 0.35)
    return { ok: false, reason: "Move closer so your face fills the frame." };
  if (w > 0.9 || h > 0.95)
    return { ok: false, reason: "Move back a little so your whole face is visible." };

  // Any hand landmark over the face means it is (partly) covered.
  const pad = 0.03;
  for (const hand of d.hand.detect(image).landmarks) {
    const over = hand.filter(
      (p) => p.x > box.x0 - pad && p.x < box.x1 + pad && p.y > box.y0 - pad && p.y < box.y1 + pad,
    ).length;
    if (over >= 3)
      return { ok: false, reason: "Your hand is covering your face. Remove it and retake." };
  }

  return { ok: true };
}
