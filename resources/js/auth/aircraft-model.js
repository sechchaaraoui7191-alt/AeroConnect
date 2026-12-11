import * as THREE from 'three';

// A single continuous mesh assembly; no pose images, opacity swaps or external model downloads.
export function createAircraft() {
    const aircraft = new THREE.Group();
    const shell = new THREE.MeshPhysicalMaterial({ color: 0xf3f5f6, metalness: .18, roughness: .32, clearcoat: .32 });
    const wingPaint = new THREE.MeshStandardMaterial({ color: 0xe8edf0, metalness: .24, roughness: .4, side: THREE.DoubleSide });
    const silver = new THREE.MeshStandardMaterial({ color: 0xaab5bc, metalness: .8, roughness: .28 });
    const dark = new THREE.MeshStandardMaterial({ color: 0x16232c, metalness: .45, roughness: .4, side: THREE.DoubleSide });
    const glass = new THREE.MeshPhysicalMaterial({ color: 0x152c3b, metalness: .35, roughness: .14, clearcoat: .9, side: THREE.DoubleSide });
    const profile = [
        [-5.9,.025],[-5.65,.11],[-5.3,.23],[-4.8,.36],[-4,.52],[-3,.65],[-2,.73],
        [0,.75],[2.7,.75],[3.6,.7],[4.3,.6],[4.9,.46],[5.35,.3],[5.6,.14],[5.73,.025],[5.75,0],
    ];
    const curve = new THREE.SplineCurve(profile.map(([z,r]) => new THREE.Vector2(r,z)));
    const fuselageGeometry = new THREE.LatheGeometry(curve.getPoints(140).map(p => new THREE.Vector2(Math.max(0,p.x),p.y)),64);
    fuselageGeometry.rotateX(Math.PI / 2);
    aircraft.add(new THREE.Mesh(fuselageGeometry,shell));

    const radius = (z) => {
        for (let i=1;i<profile.length;i++) {
            if (z <= profile[i][0]) {
                const [a,r1]=profile[i-1], [b,r2]=profile[i];
                return THREE.MathUtils.lerp(r1,r2,(z-a)/(b-a));
            }
        }
        return .02;
    };
    const surface = (angle,z,offset=.012) => {
        const r = radius(z)+offset;
        return [Math.sin(angle)*r,Math.cos(angle)*r,z];
    };
    const quad = (points,material) => {
        const geometry = new THREE.BufferGeometry();
        geometry.setAttribute('position',new THREE.Float32BufferAttribute(points.flat(),3));
        geometry.setIndex([0,1,2,0,2,3]);
        geometry.computeVertexNormals();
        const mesh = new THREE.Mesh(geometry,material);
        aircraft.add(mesh);
        return mesh;
    };
    // Cockpit glazing follows the curved nose instead of floating in front of it.
    for (const [a,b] of [[-.99,-.55],[-.52,-.035],[.035,.52],[.55,.99]]) {
        quad([surface(a,4.18),surface(b,4.18),surface(b*.9,4.98),surface(a*.9,4.98)],glass);
    }

    const prism = (vertices,thickness,material=wingPaint) => {
        const points = [...vertices.map(v => [v[0],v[1]+thickness/2,v[2]]),...vertices.map(v => [v[0],v[1]-thickness/2,v[2]])];
        const indices=[],n=vertices.length;
        for(let i=1;i<n-1;i++) indices.push(0,i,i+1,n,n+i+1,n+i);
        for(let i=0;i<n;i++){const j=(i+1)%n;indices.push(i,n+i,n+j,i,n+j,j);}
        const geometry=new THREE.BufferGeometry();
        geometry.setAttribute('position',new THREE.Float32BufferAttribute(points.flat(),3));
        geometry.setIndex(indices);geometry.computeVertexNormals();
        const mesh=new THREE.Mesh(geometry,material);aircraft.add(mesh);return mesh;
    };
    for(const side of [-1,1]) {
        prism([[side*.57,-.12,1.05],[side*2.8,-.03,.36],[side*8.45,.4,-2.18],[side*8.25,.4,-2.95],[side*.62,-.12,-1.85]],.09);
        // Upright winglets and swept horizontal stabilizers.
        const winglet=prism([[side*8.24,.4,-2.91],[side*8.47,.4,-2.17],[side*8.75,1.16,-2.56],[side*8.58,1.22,-2.87]],.055);
        winglet.material=shell;
        prism([[side*.3,.46,-3.82],[side*3.05,.67,-5.25],[side*3.0,.67,-5.78],[side*.29,.46,-5.14]],.07);
        const light=new THREE.Mesh(new THREE.SphereGeometry(.035,10,8),new THREE.MeshStandardMaterial({color:side<0?0xc7443b:0x43a88a,emissive:side<0?0x6e120d:0x075338,emissiveIntensity:.4}));
        light.position.set(side*8.45,.44,-2.38);aircraft.add(light);
    }
    // Vertical fin, extruded sideways.
    const finShape = new THREE.Shape();
    finShape.moveTo(-5.55,.28);finShape.lineTo(-5.5,2.85);finShape.lineTo(-5.05,2.85);finShape.lineTo(-3.7,.35);finShape.closePath();
    const finGeometry=new THREE.ExtrudeGeometry(finShape,{depth:.095,bevelEnabled:true,bevelSegments:2,steps:1,bevelSize:.025,bevelThickness:.02});
    // Shape x represents longitudinal z, shape y is altitude.
    finGeometry.rotateY(-Math.PI/2);
    const fin=new THREE.Mesh(finGeometry,shell);fin.position.x=.0475;aircraft.add(fin);

    // Cabin windows share geometry and are instanced, keeping GPU draw calls low.
    const windowShape=new THREE.Shape();
    windowShape.moveTo(-.045,-.075);windowShape.quadraticCurveTo(-.065,-.075,-.065,-.045);windowShape.lineTo(-.065,.045);windowShape.quadraticCurveTo(-.065,.075,-.035,.075);windowShape.lineTo(.035,.075);windowShape.quadraticCurveTo(.065,.075,.065,.045);windowShape.lineTo(.065,-.045);windowShape.quadraticCurveTo(.065,-.075,.035,-.075);windowShape.closePath();
    const windowGeometry=new THREE.ShapeGeometry(windowShape);
    const windowCount=29;
    const windows=new THREE.InstancedMesh(windowGeometry,glass,windowCount*2);
    const dummy=new THREE.Object3D();let windowIndex=0;
    for(const side of [-1,1]) for(let i=0;i<windowCount;i++) {
        const z=-3.7+i*.25,angle=side*1.24;
        dummy.position.fromArray(surface(angle,z,.015));dummy.rotation.set(0,side*Math.PI/2,0);dummy.updateMatrix();
        windows.setMatrixAt(windowIndex++,dummy.matrix);
    }
    aircraft.add(windows);

    const fans=[];
    for(const side of [-1,1]) {
        const engine=new THREE.Group();engine.position.set(side*2.75,-.81,.68);
        const nacelleProfile=[new THREE.Vector2(.29,-.82),new THREE.Vector2(.38,-.55),new THREE.Vector2(.49,.0),new THREE.Vector2(.55,.58),new THREE.Vector2(.56,.82),new THREE.Vector2(.53,.92),new THREE.Vector2(.47,.91),new THREE.Vector2(.445,.62),new THREE.Vector2(.43,.28)];
        const nacelle=new THREE.LatheGeometry(nacelleProfile,56);nacelle.rotateX(Math.PI/2);
        const housing=new THREE.Mesh(nacelle,shell);housing.material=shell.clone();housing.material.side=THREE.DoubleSide;engine.add(housing);
        const lip=new THREE.Mesh(new THREE.TorusGeometry(.505,.035,12,56),silver);lip.position.z=.89;engine.add(lip);
        const ductGeometry=new THREE.CylinderGeometry(.455,.43,.55,48,1,true);ductGeometry.rotateX(Math.PI/2);
        const duct=new THREE.Mesh(ductGeometry,dark);duct.position.z=.49;engine.add(duct);
        const disk=new THREE.Mesh(new THREE.CircleGeometry(.43,48),dark);disk.position.z=.23;engine.add(disk);
        const fan=new THREE.Group();fan.position.z=.27;
        const bladeShape=new THREE.Shape();bladeShape.moveTo(.08,-.025);bladeShape.lineTo(.40,.035);bladeShape.lineTo(.405,.085);bladeShape.lineTo(.12,.025);bladeShape.closePath();
        const bladeGeometry=new THREE.ShapeGeometry(bladeShape);
        for(let i=0;i<18;i++){const blade=new THREE.Mesh(bladeGeometry,silver);blade.rotation.z=i*Math.PI*2/18;fan.add(blade);}
        const spinnerGeometry=new THREE.ConeGeometry(.11,.25,32);spinnerGeometry.rotateX(Math.PI/2);
        const spinner=new THREE.Mesh(spinnerGeometry,silver);spinner.position.z=.10;fan.add(spinner);engine.add(fan);fans.push(fan);
        aircraft.add(engine);
        prism([[side*2.68,-.1,.33],[side*2.82,-.1,.33],[side*2.82,-.64,-.22],[side*2.68,-.64,-.22]],.10,shell);
    }
    const belly=new THREE.Mesh(new THREE.SphereGeometry(1,32,16),shell);belly.scale.set(.82,.25,1.65);belly.position.set(0,-.56,-.7);aircraft.add(belly);
    return { aircraft, fans };
}
