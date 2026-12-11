Cloud background: nuage.MP4.mp4 supplied by the user, copied without modification to clouds.mp4. Played muted in the login page.
Airplane source: codex-clipboard-9ae61b5a-cb9e-44d3-8eae-7a9001e35de8.png supplied by the user.
Airplane cutout: prepared with the built-in image generation/editing tool, saved as airplane-cutout.png with alpha transparency.
Editing prompt: Remove only the white background. Preserve the white passenger airplane, its landing gear, engines, windows, orientation, lighting and proportions. No new objects, text, shadows or redesign. Crop around the aircraft with small transparent margins.

airplane-front.png and airplane-under.png: generated with the built-in image tool, using the original cutout as reference, on transparent backgrounds.
Front prompt: Same plain white twin-engine passenger jet, exactly head-on, nose toward viewer, symmetrical wings and engines, landing gear retracted, entire plane uncut, soft daylight, no text or sky.
Underside prompt: Same plain white twin-engine passenger jet, camera directly underneath, nose toward top, tail toward bottom, symmetrical wings, underside structure visible, landing gear retracted, entire plane uncut, transparent background, no text or sky.

Current login animation uses a single procedural Three.js aircraft (resources/js/auth/aircraft-model.js), not the two pose images. airplane-front.png is only a placeholder before the 3D renderer is ready. The original images remain here as references. Three.js is installed through npm and bundled locally by Vite.
