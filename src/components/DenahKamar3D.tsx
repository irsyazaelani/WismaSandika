import React, { useEffect, useRef, useState } from 'react';
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';

interface DenahKamar3DProps {
  roomName: string;
  jenisKamar: 'AC' | 'Non-AC';
  tarifLabel: string;
  statusLabel: string;
  height?: number;
}

export const DenahKamar3D: React.FC<DenahKamar3DProps> = ({
  roomName,
  jenisKamar,
  tarifLabel,
  statusLabel,
  height,
}) => {
  const containerRef = useRef<HTMLDivElement | null>(null);
  const labelLayerRef = useRef<HTMLDivElement | null>(null);

  const [transparentWalls, setTransparentWalls] = useState(false);
  const [showLabels, setShowLabels] = useState(false);
  const [viewMode3D, setViewMode3D] = useState<'iso' | 'top'>('iso');
  const [webglError, setWebglError] = useState(false);

  const sceneApiRef = useRef<{
    setIso: () => void;
    setTop: () => void;
    setWallOpacity: (transparent: boolean) => void;
    setLabelsVisible: (visible: boolean) => void;
  } | null>(null);

  useEffect(() => {
    const container = containerRef.current;
    const labelLayer = labelLayerRef.current;
    if (!container || !labelLayer) return;

    labelLayer.innerHTML = '';
    setWebglError(false);

    let renderer: THREE.WebGLRenderer | null = null;
    let controls: OrbitControls | null = null;
    let animId = 0;

    try {
      const width = container.clientWidth || 520;
      const h = container.clientHeight || height || 330;

      const scene = new THREE.Scene();
      scene.background = new THREE.Color(0xf8fafc);

      const camera = new THREE.PerspectiveCamera(38, width / h, 0.1, 100);
      camera.position.set(0.14, 5.4, 4.15);

      renderer = new THREE.WebGLRenderer({
        antialias: true,
        alpha: false,
        powerPreference: 'high-performance',
      });
      renderer.setSize(width, h);
      renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
      renderer.shadowMap.enabled = true;
      renderer.shadowMap.type = THREE.PCFSoftShadowMap;
      renderer.domElement.style.display = 'block';
      renderer.domElement.style.width = '100%';
      renderer.domElement.style.height = '100%';
      container.appendChild(renderer.domElement);

      controls = new OrbitControls(camera, renderer.domElement);
      controls.enableDamping = true;
      controls.dampingFactor = 0.06;
      controls.target.set(0.05, 0.2, 0.25);
      controls.maxPolarAngle = Math.PI / 2 - 0.04;
      controls.minDistance = 2.5;
      controls.maxDistance = 14;

      const ambientLight = new THREE.AmbientLight(0xffffff, 0.8);
      scene.add(ambientLight);

      const dirLight = new THREE.DirectionalLight(0xfffbeb, 0.65);
      dirLight.position.set(4, 10, 6);
      dirLight.castShadow = true;
      dirLight.shadow.mapSize.width = 1024;
      dirLight.shadow.mapSize.height = 1024;
      dirLight.shadow.camera.near = 0.5;
      dirLight.shadow.camera.far = 22;
      const d = 4.2;
      dirLight.shadow.camera.left = -d;
      dirLight.shadow.camera.right = d;
      dirLight.shadow.camera.top = d;
      dirLight.shadow.camera.bottom = -d;
      dirLight.shadow.bias = -0.0005;
      scene.add(dirLight);

      const createTileTexture = (
        bgHex: string,
        lineHex: string,
        size = 128,
        lineWidth = 3
      ) => {
        const canvas = document.createElement('canvas');
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext('2d');
        if (ctx) {
          ctx.fillStyle = bgHex;
          ctx.fillRect(0, 0, size, size);
          ctx.strokeStyle = lineHex;
          ctx.lineWidth = lineWidth;
          ctx.strokeRect(0, 0, size, size);
        }
        const tex = new THREE.CanvasTexture(canvas);
        tex.wrapS = THREE.RepeatWrapping;
        tex.wrapT = THREE.RepeatWrapping;
        return tex;
      };

      const createWoodTexture = (baseHex: string, grainHex: string) => {
        const canvas = document.createElement('canvas');
        canvas.width = 256;
        canvas.height = 256;
        const ctx = canvas.getContext('2d');
        if (ctx) {
          ctx.fillStyle = baseHex;
          ctx.fillRect(0, 0, 256, 256);
          ctx.fillStyle = grainHex;
          for (let i = 0; i < 40; i++) {
            ctx.globalAlpha = 0.08 + ((i % 5) * 0.02);
            ctx.fillRect(0, (i * 23) % 256, 256, 1 + (i % 3));
          }
        }
        return new THREE.CanvasTexture(canvas);
      };

      const mainTileTex = createTileTexture('#f8fafc', '#e2e8f0', 128, 3);
      mainTileTex.repeat.set(7, 8);
      const bathTileTex = createTileTexture('#e2e8f0', '#cbd5e1', 128, 4);
      bathTileTex.repeat.set(6, 4);
      const woodTex = createWoodTexture('#a47148', '#6f4518');

      const wallMat = new THREE.MeshStandardMaterial({
        color: 0x7d848c,
        roughness: 0.75,
        transparent: true,
        opacity: 0.36,
        depthWrite: false,
      });
      const wallCapMat = new THREE.MeshStandardMaterial({
        color: 0x525860,
        roughness: 0.6,
        transparent: true,
        opacity: 0.52,
        depthWrite: false,
      });
      const wallEdgeMat = new THREE.LineBasicMaterial({
        color: 0x475569,
        transparent: true,
        opacity: 0.55,
      });
      const woodMat = new THREE.MeshStandardMaterial({ map: woodTex, roughness: 0.55 });
      const darkWoodMat = new THREE.MeshStandardMaterial({ color: 0x6f4518, roughness: 0.65 });
      const bedBrownMat = new THREE.MeshStandardMaterial({ color: 0x8d5b4c, roughness: 0.85 });
      const blanketBrownMat = new THREE.MeshStandardMaterial({ color: 0x6e473b, roughness: 0.88 });
      const pillowMat = new THREE.MeshStandardMaterial({ color: 0xa17264, roughness: 0.8 });
      const whiteDoorMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.35 });
      const whiteCeramicMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.15 });
      const yellowCurtainMat = new THREE.MeshStandardMaterial({ color: 0xeab308, roughness: 0.55 });
      const glassMat = new THREE.MeshPhysicalMaterial({
        color: 0xbae6fd,
        transparent: true,
        opacity: 0.45,
        roughness: 0.1,
      });
      const chromeMat = new THREE.MeshStandardMaterial({
        color: 0xdbeafe,
        metalness: 0.85,
        roughness: 0.2,
      });

      const mainFloor = new THREE.Mesh(
        new THREE.BoxGeometry(2.8, 0.1, 3.2),
        new THREE.MeshStandardMaterial({ map: mainTileTex, roughness: 0.4 })
      );
      mainFloor.position.set(0.0, -0.05, 0.6);
      mainFloor.receiveShadow = true;
      scene.add(mainFloor);

      const bathFloor = new THREE.Mesh(
        new THREE.BoxGeometry(1.75, 0.08, 1.15),
        new THREE.MeshStandardMaterial({ map: bathTileTex, roughness: 0.5 })
      );
      bathFloor.position.set(0.525, -0.04, -1.575);
      bathFloor.receiveShadow = true;
      scene.add(bathFloor);

      const wallThick = 0.09;
      const wallH = 1.35;
      const wallMeshes: THREE.Mesh[] = [];

      const addWall = (
        x1: number,
        z1: number,
        x2: number,
        z2: number,
        customHeight = wallH,
        yOffset = 0
      ) => {
        const dx = x2 - x1;
        const dz = z2 - z1;
        const len = Math.hypot(dx, dz);
        const cx = (x1 + x2) / 2;
        const cz = (z1 + z2) / 2;
        const angle = Math.atan2(dz, dx);

        const geom = new THREE.BoxGeometry(len + wallThick, customHeight, wallThick);
        const mesh = new THREE.Mesh(geom, [
          wallMat,
          wallMat,
          wallCapMat,
          wallMat,
          wallMat,
          wallMat,
        ]);
        mesh.position.set(cx, yOffset + customHeight / 2, cz);
        mesh.rotation.y = -angle;
        mesh.receiveShadow = true;
        mesh.renderOrder = 2;

        const edges = new THREE.EdgesGeometry(geom);
        const line = new THREE.LineSegments(edges, wallEdgeMat);
        mesh.add(line);

        scene.add(mesh);
        wallMeshes.push(mesh);
      };

      addWall(-1.4, -1.0, -1.4, 2.2);
      addWall(1.4, -2.15, 1.4, 2.2);
      addWall(-1.4, 2.2, -0.25, 2.2);
      addWall(-0.25, 2.2, 0.4, 2.2, 0.38, 0);
      addWall(0.4, 2.2, 0.6, 2.2);
      addWall(1.3, 2.2, 1.4, 2.2);
      addWall(-1.4, -1.0, 0.72, -1.0);
      addWall(1.3, -1.0, 1.4, -1.0);
      addWall(-0.35, -1.0, -0.35, -2.15);
      addWall(-0.35, -2.15, 1.4, -2.15);

      const bedGroup = new THREE.Group();
      bedGroup.position.set(-0.9, 0, 0.0);
      scene.add(bedGroup);

      const bedBase = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.2, 1.9), woodMat);
      bedBase.position.y = 0.1;
      bedBase.castShadow = true;
      bedBase.receiveShadow = true;
      bedGroup.add(bedBase);

      const headboard = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.72, 0.07), woodMat);
      headboard.position.set(0, 0.36, -0.915);
      headboard.castShadow = true;
      bedGroup.add(headboard);

      const mattress = new THREE.Mesh(new THREE.BoxGeometry(0.86, 0.18, 1.82), bedBrownMat);
      mattress.position.set(0, 0.27, 0.02);
      mattress.castShadow = true;
      bedGroup.add(mattress);

      const blanket = new THREE.Mesh(new THREE.BoxGeometry(0.88, 0.19, 1.18), blanketBrownMat);
      blanket.position.set(0, 0.275, 0.34);
      blanket.castShadow = true;
      bedGroup.add(blanket);

      const pillow = new THREE.Mesh(new THREE.BoxGeometry(0.52, 0.1, 0.3), pillowMat);
      pillow.position.set(0, 0.39, -0.62);
      pillow.castShadow = true;
      bedGroup.add(pillow);

      const wardrobeGroup = new THREE.Group();
      wardrobeGroup.position.set(-0.9, 0, 1.915);
      scene.add(wardrobeGroup);

      const wardrobeBox = new THREE.Mesh(new THREE.BoxGeometry(0.9, 1.12, 0.46), woodMat);
      wardrobeBox.position.y = 0.56;
      wardrobeBox.castShadow = true;
      wardrobeBox.receiveShadow = true;
      wardrobeGroup.add(wardrobeBox);

      const wardrobeLine = new THREE.Mesh(new THREE.BoxGeometry(0.02, 1.04, 0.02), darkWoodMat);
      wardrobeLine.position.set(0, 0.56, -0.235);
      wardrobeGroup.add(wardrobeLine);

      const deskGroup = new THREE.Group();
      deskGroup.position.set(0.125, 0, -0.7);
      scene.add(deskGroup);

      const deskTop = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.045, 0.48), woodMat);
      deskTop.position.y = 0.7;
      deskTop.castShadow = true;
      deskGroup.add(deskTop);

      const legGeo = new THREE.BoxGeometry(0.045, 0.7, 0.44);
      const legL = new THREE.Mesh(legGeo, darkWoodMat);
      legL.position.set(-0.44, 0.35, 0);
      const legR = legL.clone();
      legR.position.x = 0.44;
      deskGroup.add(legL, legR);

      const chairGroup = new THREE.Group();
      chairGroup.position.set(0.1, 0, -0.22);
      scene.add(chairGroup);

      const seat = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.04, 0.3), woodMat);
      seat.position.y = 0.42;
      seat.castShadow = true;
      chairGroup.add(seat);

      const chairBack = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.34, 0.04), darkWoodMat);
      chairBack.position.set(0, 0.59, 0.13);
      chairBack.castShadow = true;
      chairGroup.add(chairBack);

      const cLegGeo = new THREE.BoxGeometry(0.035, 0.42, 0.035);
      (
        [
          [-0.13, -0.12],
          [0.13, -0.12],
          [-0.13, 0.12],
          [0.13, 0.12],
        ] as [number, number][]
      ).forEach(([lx, lz]) => {
        const cl = new THREE.Mesh(cLegGeo, darkWoodMat);
        cl.position.set(lx, 0.21, lz);
        chairGroup.add(cl);
      });

      const colokan = new THREE.Mesh(
        new THREE.BoxGeometry(0.13, 0.08, 0.03),
        new THREE.MeshStandardMaterial({ color: 0xffffff })
      );
      colokan.position.set(0.52, 0.82, -0.94);
      scene.add(colokan);

      if (jenisKamar === 'AC') {
        const acGroup = new THREE.Group();
        acGroup.position.set(-0.9, 1.07, -0.89);

        const acBody = new THREE.Mesh(
          new THREE.BoxGeometry(0.78, 0.21, 0.16),
          whiteCeramicMat
        );
        acBody.castShadow = true;
        acBody.receiveShadow = true;

        const acFrontTrim = new THREE.Mesh(
          new THREE.BoxGeometry(0.76, 0.02, 0.015),
          chromeMat
        );
        acFrontTrim.position.set(0, 0.03, 0.082);

        const acVent = new THREE.Mesh(
          new THREE.BoxGeometry(0.68, 0.045, 0.025),
          new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.5 })
        );
        acVent.position.set(0, -0.06, 0.078);

        const acBlade = new THREE.Mesh(
          new THREE.BoxGeometry(0.66, 0.012, 0.035),
          whiteDoorMat
        );
        acBlade.position.set(0, -0.078, 0.088);

        const acLed = new THREE.Mesh(
          new THREE.BoxGeometry(0.035, 0.015, 0.012),
          new THREE.MeshBasicMaterial({ color: 0x10b981 })
        );
        acLed.position.set(0.28, 0.045, 0.085);

        acGroup.add(acBody, acFrontTrim, acVent, acBlade, acLed);
        scene.add(acGroup);
      }

      const winGroup = new THREE.Group();
      winGroup.position.set(0.075, 0, 2.2);
      scene.add(winGroup);

      const winFrame = new THREE.Mesh(new THREE.BoxGeometry(0.65, 0.76, 0.11), whiteDoorMat);
      winFrame.position.y = 0.76;
      winGroup.add(winFrame);

      const winGlass = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.66, 0.12), glassMat);
      winGlass.position.y = 0.76;
      winGroup.add(winGlass);

      const createCurtainSide = (xOffset: number) => {
        const cGroup = new THREE.Group();
        for (let i = 0; i < 3; i++) {
          const fold = new THREE.Mesh(
            new THREE.CylinderGeometry(0.032, 0.038, 1.05, 12),
            yellowCurtainMat
          );
          fold.position.set((i - 1) * 0.045, 0.64, -0.07);
          fold.castShadow = true;
          cGroup.add(fold);
        }
        cGroup.position.x = xOffset;
        return cGroup;
      };
      winGroup.add(createCurtainSide(-0.26));
      winGroup.add(createCurtainSide(0.26));

      const mainDoorPivot = new THREE.Group();
      mainDoorPivot.position.set(1.3, 0, 2.2);
      mainDoorPivot.rotation.y = -Math.PI / 6;
      scene.add(mainDoorPivot);

      const mainDoor = new THREE.Mesh(new THREE.BoxGeometry(0.7, 1.18, 0.05), whiteDoorMat);
      mainDoor.position.set(-0.35, 0.59, 0);
      mainDoor.castShadow = true;
      mainDoorPivot.add(mainDoor);

      const bathDoorPivot = new THREE.Group();
      bathDoorPivot.position.set(0.72, 0, -1.0);
      bathDoorPivot.rotation.y = Math.PI / 6;
      scene.add(bathDoorPivot);

      const bathDoor = new THREE.Mesh(new THREE.BoxGeometry(0.58, 1.18, 0.05), whiteDoorMat);
      bathDoor.position.set(0.29, 0.59, 0);
      bathDoor.castShadow = true;
      bathDoorPivot.add(bathDoor);

      const smallTableGroup = new THREE.Group();
      smallTableGroup.position.set(-0.04, 0.72, -1.995);
      scene.add(smallTableGroup);

      const floatingShelf = new THREE.Mesh(new THREE.BoxGeometry(0.52, 0.035, 0.22), woodMat);
      floatingShelf.castShadow = true;
      smallTableGroup.add(floatingShelf);

      const bracketGeo = new THREE.BoxGeometry(0.02, 0.05, 0.16);
      const bracketL = new THREE.Mesh(bracketGeo, darkWoodMat);
      bracketL.position.set(-0.2, -0.04, -0.02);
      const bracketR = bracketL.clone();
      bracketR.position.x = 0.2;
      smallTableGroup.add(bracketL, bracketR);

      const wcGroup = new THREE.Group();
      wcGroup.position.set(-0.04, 0, -1.62);
      scene.add(wcGroup);

      const wcMatBase = new THREE.Mesh(
        new THREE.BoxGeometry(0.46, 0.025, 0.52),
        whiteCeramicMat
      );
      wcMatBase.position.y = 0.0125;
      wcGroup.add(wcMatBase);

      const wcTank = new THREE.Mesh(new THREE.BoxGeometry(0.36, 0.38, 0.16), whiteCeramicMat);
      wcTank.position.set(0, 0.38, -0.17);
      wcTank.castShadow = true;
      wcGroup.add(wcTank);

      const wcFlushBtn = new THREE.Mesh(
        new THREE.CylinderGeometry(0.025, 0.025, 0.02, 16),
        chromeMat
      );
      wcFlushBtn.position.set(0, 0.575, -0.17);
      wcGroup.add(wcFlushBtn);

      const wcBowl = new THREE.Mesh(
        new THREE.CylinderGeometry(0.14, 0.11, 0.32, 24),
        whiteCeramicMat
      );
      wcBowl.position.set(0, 0.17, 0.05);
      wcBowl.scale.set(1, 1, 1.35);
      wcBowl.castShadow = true;
      wcGroup.add(wcBowl);

      const wcRim = new THREE.Mesh(
        new THREE.CylinderGeometry(0.15, 0.14, 0.04, 24),
        whiteCeramicMat
      );
      wcRim.position.set(0, 0.34, 0.05);
      wcRim.scale.set(1, 1, 1.35);
      wcGroup.add(wcRim);

      const wcInnerHole = new THREE.Mesh(
        new THREE.CylinderGeometry(0.1, 0.08, 0.042, 20),
        new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.3 })
      );
      wcInnerHole.position.set(0, 0.342, 0.06);
      wcInnerHole.scale.set(1, 1, 1.3);
      wcGroup.add(wcInnerHole);

      const showerGroup = new THREE.Group();
      showerGroup.position.set(0.95, 0, -2.1);
      scene.add(showerGroup);

      const showerPipe = new THREE.Mesh(
        new THREE.CylinderGeometry(0.015, 0.015, 1.08, 12),
        chromeMat
      );
      showerPipe.position.set(0, 0.56, 0.03);
      showerGroup.add(showerPipe);

      const showerMixer = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.05, 0.06), chromeMat);
      showerMixer.position.set(0, 0.55, 0.05);
      showerGroup.add(showerMixer);

      const showerArm = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.035, 0.3), chromeMat);
      showerArm.position.set(0, 1.09, 0.15);
      showerGroup.add(showerArm);

      const showerHead = new THREE.Mesh(
        new THREE.CylinderGeometry(0.08, 0.095, 0.03, 20),
        chromeMat
      );
      showerHead.position.set(0, 1.06, 0.27);
      showerGroup.add(showerHead);

      const drainGroup = new THREE.Group();
      drainGroup.position.set(-0.04, 0.005, -1.22);
      scene.add(drainGroup);

      drainGroup.add(new THREE.Mesh(new THREE.BoxGeometry(0.13, 0.01, 0.13), chromeMat));
      const drainHole = new THREE.Mesh(
        new THREE.CylinderGeometry(0.042, 0.042, 0.012, 16),
        new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.8 })
      );
      drainHole.position.y = 0.001;
      drainGroup.add(drainHole);

      const labelsData: { text: string; pos: THREE.Vector3 }[] = [
        { text: 'Kasur', pos: new THREE.Vector3(-0.9, 0.55, 0.0) },
        { text: 'Lemari', pos: new THREE.Vector3(-0.9, 1.25, 1.91) },
        { text: 'Meja', pos: new THREE.Vector3(0.12, 0.85, -0.7) },
        { text: 'Kursi', pos: new THREE.Vector3(0.1, 0.72, -0.22) },
        { text: 'Colokan', pos: new THREE.Vector3(0.52, 0.98, -0.94) },
        { text: 'Pintu', pos: new THREE.Vector3(1.01, 1.28, -1.0) },
        { text: 'Jendela', pos: new THREE.Vector3(0.075, 1.28, 2.2) },
        { text: 'Pintu', pos: new THREE.Vector3(0.95, 1.28, 2.2) },
        { text: 'Meja kecil', pos: new THREE.Vector3(-0.04, 0.88, -2.0) },
        { text: 'Closet WC', pos: new THREE.Vector3(-0.04, 0.65, -1.55) },
        { text: 'Shower', pos: new THREE.Vector3(0.95, 1.25, -1.92) },
      ];
      if (jenisKamar === 'AC') {
        labelsData.push({ text: 'AC', pos: new THREE.Vector3(-0.9, 1.32, -0.89) });
      }

      let labelsActive = showLabels;
      const labelNodes = labelsData.map((item) => {
        const el = document.createElement('div');
        el.className = 'denah-label';
        el.textContent = item.text;
        el.style.display = labelsActive ? 'block' : 'none';
        labelLayer.appendChild(el);
        return { el, pos: item.pos };
      });

      const updateLabels = () => {
        if (!labelsActive || !container) return;
        const widthHalf = container.clientWidth / 2;
        const heightHalf = container.clientHeight / 2;
        labelNodes.forEach((node) => {
          const v = node.pos.clone().project(camera);
          if (v.z > 1) {
            node.el.style.opacity = '0';
            return;
          }
          node.el.style.opacity = '1';
          node.el.style.left = `${v.x * widthHalf + widthHalf}px`;
          node.el.style.top = `${-v.y * heightHalf + heightHalf}px`;
        });
      };

      sceneApiRef.current = {
        setIso: () => {
          camera.position.set(0.14, 5.4, 4.15);
          controls?.target.set(0.05, 0.2, 0.25);
          controls?.update();
        },
        setTop: () => {
          camera.position.set(0.05, 6.9, 0.26);
          controls?.target.set(0.05, 0.0, 0.25);
          controls?.update();
        },
        setWallOpacity: (isTransparent: boolean) => {
          wallMat.transparent = isTransparent;
          wallMat.opacity = isTransparent ? 0.36 : 1.0;
          wallMat.depthWrite = !isTransparent;
          wallMat.needsUpdate = true;

          wallCapMat.transparent = isTransparent;
          wallCapMat.opacity = isTransparent ? 0.52 : 1.0;
          wallCapMat.depthWrite = !isTransparent;
          wallCapMat.needsUpdate = true;

          wallMeshes.forEach((m) => {
            m.castShadow = !isTransparent;
          });
        },
        setLabelsVisible: (visible: boolean) => {
          labelsActive = visible;
          labelNodes.forEach((n) => {
            n.el.style.display = visible ? 'block' : 'none';
          });
        },
      };

      const handleResize = () => {
        if (!container || !renderer) return;
        const nw = container.clientWidth || 400;
        const nh = container.clientHeight || height || 330;
        camera.aspect = nw / nh;
        camera.updateProjectionMatrix();
        renderer.setSize(nw, nh);
      };

      const ro = new ResizeObserver(handleResize);
      ro.observe(container);

      const animate = () => {
        animId = window.requestAnimationFrame(animate);
        controls?.update();
        renderer?.render(scene, camera);
        updateLabels();
      };
      animate();

      return () => {
        window.cancelAnimationFrame(animId);
        ro.disconnect();
        controls?.dispose();
        if (renderer) {
          renderer.dispose();
          if (renderer.domElement.parentNode === container) {
            container.removeChild(renderer.domElement);
          }
        }
        labelLayer.innerHTML = '';
        sceneApiRef.current = null;
      };
    } catch {
      setWebglError(true);
    }
  }, [jenisKamar, height]);

  return (
    <div className="denah-3d-wrap">
      <div className="denah-room-hud-bar">
        <span className="denah-hud-title">{roomName}</span>
        <span className="denah-hud-meta">
          {jenisKamar} · {tarifLabel} · {statusLabel}
        </span>
      </div>
      <div
        className="denah-3d-shell"
        style={height ? { height } : undefined}
      >
        <div ref={containerRef} className="denah-3d-canvas-host" />
        <div ref={labelLayerRef} className="denah-label-layer" />

      {webglError && (
        <div className="denah-webgl-fallback">
          <div className="denah-fallback-box">
            <strong>Denah 2D/3D {roomName}</strong>
            <p>
              Kasur Single · Lemari Kayu · Meja &amp; Kursi Belajar · Jendela Gorden ·{' '}
              Kamar Mandi Dalam (Closet WC &amp; Shower){jenisKamar === 'AC' ? ' · Unit AC' : ''}
            </p>
          </div>
        </div>
      )}

      <div className="denah-controls">
        <button
          type="button"
          className={`denah-btn ${viewMode3D === 'iso' ? 'is-active' : ''}`}
          onClick={() => {
            setViewMode3D('iso');
            sceneApiRef.current?.setIso();
          }}
        >
          Sudut 3D
        </button>
        <button
          type="button"
          className={`denah-btn ${viewMode3D === 'top' ? 'is-active' : ''}`}
          onClick={() => {
            setViewMode3D('top');
            sceneApiRef.current?.setTop();
          }}
        >
          Tampak Atas
        </button>
        <button
          type="button"
          className="denah-btn"
          onClick={() => {
            const next = !transparentWalls;
            setTransparentWalls(next);
            sceneApiRef.current?.setWallOpacity(next);
          }}
        >
          Dinding: {transparentWalls ? 'Transparan' : 'Solid'}
        </button>
        <button
          type="button"
          className="denah-btn"
          onClick={() => {
            const next = !showLabels;
            setShowLabels(next);
            sceneApiRef.current?.setLabelsVisible(next);
          }}
        >
          Label: {showLabels ? 'ON' : 'OFF'}
        </button>
      </div>
      </div>
    </div>
  );
};
