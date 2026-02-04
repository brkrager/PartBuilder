/**
 * DXF to SVG Path Converter
 * Converts DXF entities to SVG path strings for lathe profile configuration
 * Vibe Coded by Claude
 */

class DXFToSVGConverter {
  /**
   * Main conversion function
   * @param {string} dxfContent - The DXF file content as a string
   * @param {number} maxSegmentLength - Maximum length for curve approximation (in file units)
   * @param {number} stitchTolerance - Tolerance for stitching endpoints together (in file units)
   * @returns {Object} - { closedPaths: string[], openPaths: string[], units: string }
   */
  static convert(dxfContent, maxSegmentLength = 0.1, stitchTolerance = 0.0001) {
    const parser = new DXFParser();
    const entities = parser.parse(dxfContent);
    const units = parser.getUnits();
    
    // Convert maxSegmentLength and stitchTolerance based on units
    // If units are inches but defaults were mm, convert
    const actualMaxLength = maxSegmentLength;
    const actualStitchTolerance = stitchTolerance;
    
    // Convert all entities to path segments
    const pathSegments = entities.map(entity => 
      this.entityToPathSegment(entity, actualMaxLength)
    ).filter(seg => seg !== null);
    
    // Stitch segments together
    const stitchedPaths = this.stitchSegments(pathSegments, actualStitchTolerance);
    
    // Separate into closed and open paths
    const closedPaths = [];
    const openPaths = [];
    
    for (const path of stitchedPaths) {
      const svgPath = this.pathSegmentToSVG(path);
      if (path.closed) {
        closedPaths.push(svgPath);
      } else {
        openPaths.push(svgPath);
      }
    }
    
    return {
      closedPaths,
      openPaths,
      units
    };
  }
  
  /**
   * Convert a single DXF entity to a path segment
   */
  static entityToPathSegment(entity, maxSegmentLength) {
    switch (entity.type) {
      case 'LINE':
        return this.lineToSegment(entity);
      case 'LWPOLYLINE':
      case 'POLYLINE':
        return this.polylineToSegment(entity, maxSegmentLength);
      case 'ARC':
        return this.arcToSegment(entity, maxSegmentLength);
      case 'CIRCLE':
        return this.circleToSegment(entity, maxSegmentLength);
      case 'SPLINE':
        return this.splineToSegment(entity, maxSegmentLength);
      case 'ELLIPSE':
        return this.ellipseToSegment(entity, maxSegmentLength);
      default:
        console.warn(`Unsupported entity type: ${entity.type}`);
        return null;
    }
  }
  
  static lineToSegment(entity) {
    return {
      points: [
        { x: entity.start.x, y: entity.start.y },
        { x: entity.end.x, y: entity.end.y }
      ],
      closed: false
    };
  }
  
  static polylineToSegment(entity, maxSegmentLength) {
    const points = [];
    
    for (let i = 0; i < entity.vertices.length; i++) {
      const vertex = entity.vertices[i];
      const nextVertex = entity.vertices[i + 1];
      
      points.push({ x: vertex.x, y: vertex.y });
      
      // Handle bulge (arc segment between vertices)
      if (vertex.bulge && vertex.bulge !== 0 && nextVertex) {
        const arcPoints = this.approximateBulge(
          vertex,
          nextVertex,
          vertex.bulge,
          maxSegmentLength
        );
        // Add arc points (excluding the first point which is already added)
        points.push(...arcPoints.slice(1));
      }
    }
    
    return {
      points,
      closed: entity.closed || false
    };
  }
  
  static arcToSegment(entity, maxSegmentLength) {
    const points = this.approximateArc(
      entity.center.x,
      entity.center.y,
      entity.radius,
      entity.startAngle,
      entity.endAngle,
      maxSegmentLength
    );
    
    return {
      points,
      closed: false
    };
  }
  
  static circleToSegment(entity, maxSegmentLength) {
    const points = this.approximateArc(
      entity.center.x,
      entity.center.y,
      entity.radius,
      0,
      360,
      maxSegmentLength
    );
    
    return {
      points,
      closed: true
    };
  }
  
  static splineToSegment(entity, maxSegmentLength) {
    // Approximate spline using control points
    const points = this.approximateSpline(entity, maxSegmentLength);
    
    return {
      points,
      closed: entity.closed || false
    };
  }
  
  static ellipseToSegment(entity, maxSegmentLength) {
    const points = this.approximateEllipse(entity, maxSegmentLength);
    
    return {
      points,
      closed: !entity.hasOwnProperty('startAngle') // Full ellipse if no start/end angles
    };
  }
  
  /**
   * Approximate an arc with line segments
   */
  static approximateArc(cx, cy, radius, startAngle, endAngle, maxSegmentLength) {
    const points = [];
    
    // Convert angles to radians
    const startRad = startAngle * Math.PI / 180;
    let endRad = endAngle * Math.PI / 180;
    
    // Handle angle wrapping
    if (endRad <= startRad) {
      endRad += 2 * Math.PI;
    }
    
    const totalAngle = endRad - startRad;
    
    // Calculate number of segments needed
    const arcLength = radius * totalAngle;
    const numSegments = Math.max(2, Math.ceil(arcLength / maxSegmentLength));
    const angleStep = totalAngle / numSegments;
    
    for (let i = 0; i <= numSegments; i++) {
      const angle = startRad + i * angleStep;
      points.push({
        x: cx + radius * Math.cos(angle),
        y: cy + radius * Math.sin(angle)
      });
    }
    
    return points;
  }
  
  /**
   * Approximate a bulge (arc in polyline) with line segments
   */
  static approximateBulge(startVertex, endVertex, bulge, maxSegmentLength) {
    // Bulge defines the arc between two vertices
    // bulge = tan(angle/4) where angle is the included angle of the arc
    
    const dx = endVertex.x - startVertex.x;
    const dy = endVertex.y - startVertex.y;
    const chord = Math.sqrt(dx * dx + dy * dy);
    
    if (chord === 0) return [{ x: startVertex.x, y: startVertex.y }];
    
    const angle = 4 * Math.atan(bulge);
    const radius = chord / (2 * Math.sin(angle / 2));
    
    // Calculate arc center
    const midX = (startVertex.x + endVertex.x) / 2;
    const midY = (startVertex.y + endVertex.y) / 2;
    
    const sagitta = Math.abs(bulge) * chord / 2;
    const perpDist = Math.abs(radius) - sagitta;
    
    const perpX = -dy / chord;
    const perpY = dx / chord;
    
    const centerX = midX + perpX * perpDist * Math.sign(bulge);
    const centerY = midY + perpY * perpDist * Math.sign(bulge);
    
    // Calculate start and end angles
    const startAngle = Math.atan2(startVertex.y - centerY, startVertex.x - centerX);
    let endAngle = Math.atan2(endVertex.y - centerY, endVertex.x - centerX);
    
    if (bulge > 0 && endAngle <= startAngle) {
      endAngle += 2 * Math.PI;
    } else if (bulge < 0 && endAngle >= startAngle) {
      endAngle -= 2 * Math.PI;
    }
    
    // Approximate the arc
    const arcLength = Math.abs(radius * (endAngle - startAngle));
    const numSegments = Math.max(2, Math.ceil(arcLength / maxSegmentLength));
    const angleStep = (endAngle - startAngle) / numSegments;
    
    const points = [];
    for (let i = 0; i <= numSegments; i++) {
      const angle = startAngle + i * angleStep;
      points.push({
        x: centerX + Math.abs(radius) * Math.cos(angle),
        y: centerY + Math.abs(radius) * Math.sin(angle)
      });
    }
    
    return points;
  }
  
  /**
   * Approximate a spline with line segments
   */
  static approximateSpline(entity, maxSegmentLength) {
    const points = [];
    
    if (!entity.controlPoints || entity.controlPoints.length === 0) {
      return points;
    }
    
    // For simple approximation, we'll use the control points
    // and interpolate between them
    // A more sophisticated approach would implement proper B-spline evaluation
    
    if (entity.fitPoints && entity.fitPoints.length > 0) {
      // Use fit points if available (these are points the spline passes through)
      const fitPoints = entity.fitPoints;
      
      for (let i = 0; i < fitPoints.length - 1; i++) {
        const p1 = fitPoints[i];
        const p2 = fitPoints[i + 1];
        
        const dist = Math.sqrt(
          Math.pow(p2.x - p1.x, 2) + Math.pow(p2.y - p1.y, 2)
        );
        
        const numSegments = Math.max(1, Math.ceil(dist / maxSegmentLength));
        
        for (let j = 0; j < numSegments; j++) {
          const t = j / numSegments;
          points.push({
            x: p1.x + t * (p2.x - p1.x),
            y: p1.y + t * (p2.y - p1.y)
          });
        }
      }
      
      // Add last point
      const lastFit = fitPoints[fitPoints.length - 1];
      points.push({ x: lastFit.x, y: lastFit.y });
      
    } else {
      // Use control points for simple approximation
      // This is a simplified approach - proper B-spline evaluation would be better
      const controlPoints = entity.controlPoints;
      
      const numSamples = Math.max(
        20,
        controlPoints.length * 10
      );
      
      for (let i = 0; i <= numSamples; i++) {
        const t = i / numSamples;
        const point = this.evaluateSimpleSpline(controlPoints, t);
        points.push(point);
      }
      
      // Now subsample based on maxSegmentLength
      const subsampledPoints = [points[0]];
      for (let i = 1; i < points.length; i++) {
        const p1 = subsampledPoints[subsampledPoints.length - 1];
        const p2 = points[i];
        const dist = Math.sqrt(
          Math.pow(p2.x - p1.x, 2) + Math.pow(p2.y - p1.y, 2)
        );
        
        if (dist >= maxSegmentLength || i === points.length - 1) {
          subsampledPoints.push(p2);
        }
      }
      
      return subsampledPoints;
    }
    
    return points;
  }
  
  /**
   * Simple spline evaluation (linear interpolation between control points)
   */
  static evaluateSimpleSpline(controlPoints, t) {
    const n = controlPoints.length - 1;
    const scaledT = t * n;
    const i = Math.min(Math.floor(scaledT), n - 1);
    const localT = scaledT - i;
    
    const p1 = controlPoints[i];
    const p2 = controlPoints[i + 1];
    
    return {
      x: p1.x + localT * (p2.x - p1.x),
      y: p1.y + localT * (p2.y - p1.y)
    };
  }
  
  /**
   * Approximate an ellipse with line segments
   */
  static approximateEllipse(entity, maxSegmentLength) {
    const cx = entity.center.x;
    const cy = entity.center.y;
    
    // Major axis endpoint
    const majorX = entity.majorAxis.x;
    const majorY = entity.majorAxis.y;
    const majorRadius = Math.sqrt(majorX * majorX + majorY * majorY);
    
    // Minor radius
    const minorRadius = majorRadius * entity.axisRatio;
    
    // Rotation angle of major axis
    const rotation = Math.atan2(majorY, majorX);
    
    // Determine angle range
    const startAngle = entity.startAngle || 0;
    const endAngle = entity.endAngle || (2 * Math.PI);
    
    // Calculate circumference (approximate)
    const circumference = Math.PI * (3 * (majorRadius + minorRadius) - 
      Math.sqrt((3 * majorRadius + minorRadius) * (majorRadius + 3 * minorRadius)));
    
    const totalAngle = endAngle - startAngle;
    const arcLength = circumference * (totalAngle / (2 * Math.PI));
    
    const numSegments = Math.max(2, Math.ceil(arcLength / maxSegmentLength));
    const angleStep = totalAngle / numSegments;
    
    const points = [];
    
    for (let i = 0; i <= numSegments; i++) {
      const angle = startAngle + i * angleStep;
      
      // Parametric ellipse point
      const x = majorRadius * Math.cos(angle);
      const y = minorRadius * Math.sin(angle);
      
      // Rotate and translate
      const rotatedX = x * Math.cos(rotation) - y * Math.sin(rotation);
      const rotatedY = x * Math.sin(rotation) + y * Math.cos(rotation);
      
      points.push({
        x: cx + rotatedX,
        y: cy + rotatedY
      });
    }
    
    return points;
  }
  
  /**
   * Stitch path segments together based on endpoint proximity
   */
  static stitchSegments(segments, tolerance) {
    if (segments.length === 0) return [];
    
    // Create a working copy
    let remaining = [...segments];
    const stitched = [];
    
    while (remaining.length > 0) {
      // Start with the first remaining segment
      let current = remaining.shift();
      let changed = true;
      
      // Keep trying to stitch until no more connections found
      while (changed) {
        changed = false;
        
        for (let i = remaining.length - 1; i >= 0; i--) {
          const candidate = remaining[i];
          const connection = this.findConnection(current, candidate, tolerance);
          
          if (connection) {
            // Stitch the segments
            current = this.joinSegments(current, candidate, connection);
            remaining.splice(i, 1);
            changed = true;
            break; // Start over with the new current
          }
        }
      }
      
      stitched.push(current);
    }
    
    return stitched;
  }
  
  /**
   * Find if two segments can be connected
   * Returns connection info or null
   */
  static findConnection(seg1, seg2, tolerance) {
    const dist = (p1, p2) => Math.max(
      Math.abs(p1.x - p2.x),
      Math.abs(p1.y - p2.y)
    );
    
    const start1 = seg1.points[0];
    const end1 = seg1.points[seg1.points.length - 1];
    const start2 = seg2.points[0];
    const end2 = seg2.points[seg2.points.length - 1];
    
    // Check all possible endpoint connections
    if (dist(end1, start2) <= tolerance) {
      return { type: 'end1-start2' };
    }
    if (dist(end1, end2) <= tolerance) {
      return { type: 'end1-end2' };
    }
    if (dist(start1, start2) <= tolerance) {
      return { type: 'start1-start2' };
    }
    if (dist(start1, end2) <= tolerance) {
      return { type: 'start1-end2' };
    }
    
    return null;
  }
  
  /**
   * Join two segments based on connection type
   */
  static joinSegments(seg1, seg2, connection) {
    let points;
    
    switch (connection.type) {
      case 'end1-start2':
        // seg1 -> seg2
        points = [...seg1.points, ...seg2.points.slice(1)];
        break;
      case 'end1-end2':
        // seg1 -> reversed seg2
        points = [...seg1.points, ...seg2.points.slice(0, -1).reverse()];
        break;
      case 'start1-start2':
        // reversed seg1 -> seg2
        points = [...seg1.points.slice().reverse(), ...seg2.points.slice(1)];
        break;
      case 'start1-end2':
        // seg2 -> seg1
        points = [...seg2.points, ...seg1.points.slice(1)];
        break;
    }
    
    // Check if the stitched path is now closed
    const start = points[0];
    const end = points[points.length - 1];
    const closed = seg1.closed || seg2.closed || 
      (Math.max(Math.abs(start.x - end.x), Math.abs(start.y - end.y)) <= 0.0001);
    
    return { points, closed };
  }
  
  /**
   * Convert a path segment to SVG path string
   */
  static pathSegmentToSVG(segment) {
    if (segment.points.length === 0) return '';
    
    let path = `M ${segment.points[0].x} ${segment.points[0].y}`;
    
    for (let i = 1; i < segment.points.length; i++) {
      path += ` L ${segment.points[i].x} ${segment.points[i].y}`;
    }
    
    if (segment.closed) {
      path += ' Z';
    }
    
    return path;
  }
}


/**
 * DXF Parser
 * Parses DXF file content and extracts entities
 */
class DXFParser {
  constructor() {
    this.entities = [];
    this.units = 'mm'; // Default
    this.currentEntity = null;
    this.inEntitiesSection = false;
  }
  
  parse(dxfContent) {
    const lines = dxfContent.split('\n').map(line => line.trim());
    this.entities = [];
    
    // Parse header for units
    this.parseHeader(lines);
    
    // Parse entities
    this.parseEntities(lines);
    
    return this.entities;
  }
  
  parseHeader(lines) {
    let inHeader = false;
    
    for (let i = 0; i < lines.length - 1; i++) {
      if (lines[i] === '0' && lines[i + 1] === 'SECTION') {
        i += 2;
        if (lines[i] === '2' && lines[i + 1] === 'HEADER') {
          inHeader = true;
          i += 2;
        }
      }
      
      if (inHeader && lines[i] === '0' && lines[i + 1] === 'ENDSEC') {
        break;
      }
      
      if (inHeader && lines[i] === '9' && lines[i + 1] === '$INSUNITS') {
        i += 2;
        if (lines[i] === '70') {
          const unitsCode = parseInt(lines[i + 1]);
          this.units = this.unitsCodeToString(unitsCode);
        }
      }
    }
  }
  
  unitsCodeToString(code) {
    const unitsMap = {
      0: 'unitless',
      1: 'inches',
      2: 'feet',
      4: 'mm',
      5: 'cm',
      6: 'm',
      // Add more as needed
    };
    
    return unitsMap[code] || 'mm';
  }
  
  parseEntities(lines) {
    let i = 0;
    
    // Find ENTITIES section
    while (i < lines.length - 1) {
      if (lines[i] === '0' && lines[i + 1] === 'SECTION') {
        i += 2;
        if (lines[i] === '2' && lines[i + 1] === 'ENTITIES') {
          i += 2;
          break;
        }
      }
      i++;
    }
    
    // Parse entities
    while (i < lines.length - 1) {
      if (lines[i] === '0') {
        if (lines[i + 1] === 'ENDSEC') {
          break;
        }
        
        const entityType = lines[i + 1];
        const entity = this.parseEntity(lines, i, entityType);
        
        if (entity) {
          this.entities.push(entity);
          i = entity.endIndex;
        } else {
          i += 2;
        }
      } else {
        i++;
      }
    }
  }
  
  parseEntity(lines, startIndex, entityType) {
    let i = startIndex + 2;
    const entity = { type: entityType };
    
    switch (entityType) {
      case 'LINE':
        return this.parseLine(lines, i);
      case 'LWPOLYLINE':
        return this.parseLWPolyline(lines, i);
      case 'POLYLINE':
        return this.parsePolyline(lines, i);
      case 'ARC':
        return this.parseArc(lines, i);
      case 'CIRCLE':
        return this.parseCircle(lines, i);
      case 'SPLINE':
        return this.parseSpline(lines, i);
      case 'ELLIPSE':
        return this.parseEllipse(lines, i);
      default:
        // Skip unknown entity
        while (i < lines.length - 1) {
          if (lines[i] === '0') break;
          i++;
        }
        return { type: 'UNKNOWN', endIndex: i };
    }
  }
  
  parseLine(lines, startIndex) {
    const entity = {
      type: 'LINE',
      start: {},
      end: {}
    };
    
    let i = startIndex;
    
    while (i < lines.length - 1) {
      const code = lines[i];
      const value = lines[i + 1];
      
      if (code === '0') break;
      
      switch (code) {
        case '10': entity.start.x = parseFloat(value); break;
        case '20': entity.start.y = parseFloat(value); break;
        case '11': entity.end.x = parseFloat(value); break;
        case '21': entity.end.y = parseFloat(value); break;
      }
      
      i += 2;
    }
    
    entity.endIndex = i;
    return entity;
  }
  
  parseLWPolyline(lines, startIndex) {
    const entity = {
      type: 'LWPOLYLINE',
      vertices: [],
      closed: false
    };
    
    let i = startIndex;
    let currentVertex = null;
    
    while (i < lines.length - 1) {
      const code = lines[i];
      const value = lines[i + 1];
      
      if (code === '0') break;
      
      switch (code) {
        case '70':
          entity.closed = (parseInt(value) & 1) === 1;
          break;
        case '10':
          if (currentVertex !== null) {
            entity.vertices.push(currentVertex);
          }
          currentVertex = { x: parseFloat(value), y: 0, bulge: 0 };
          break;
        case '20':
          if (currentVertex) currentVertex.y = parseFloat(value);
          break;
        case '42':
          if (currentVertex) currentVertex.bulge = parseFloat(value);
          break;
      }
      
      i += 2;
    }
    
    if (currentVertex !== null) {
      entity.vertices.push(currentVertex);
    }
    
    entity.endIndex = i;
    return entity;
  }
  
  parsePolyline(lines, startIndex) {
    const entity = {
      type: 'POLYLINE',
      vertices: [],
      closed: false
    };
    
    let i = startIndex;
    
    // First parse the POLYLINE header
    while (i < lines.length - 1) {
      const code = lines[i];
      const value = lines[i + 1];
      
      if (code === '0') break;
      
      if (code === '70') {
        entity.closed = (parseInt(value) & 1) === 1;
      }
      
      i += 2;
    }
    
    // Now parse VERTEX entities
    while (i < lines.length - 1) {
      if (lines[i] === '0') {
        if (lines[i + 1] === 'VERTEX') {
          i += 2;
          const vertex = { x: 0, y: 0, bulge: 0 };
          
          while (i < lines.length - 1) {
            const code = lines[i];
            const value = lines[i + 1];
            
            if (code === '0') break;
            
            switch (code) {
              case '10': vertex.x = parseFloat(value); break;
              case '20': vertex.y = parseFloat(value); break;
              case '42': vertex.bulge = parseFloat(value); break;
            }
            
            i += 2;
          }
          
          entity.vertices.push(vertex);
        } else if (lines[i + 1] === 'SEQEND') {
          i += 2;
          break;
        } else {
          break;
        }
      } else {
        i++;
      }
    }
    
    entity.endIndex = i;
    return entity;
  }
  
  parseArc(lines, startIndex) {
    const entity = {
      type: 'ARC',
      center: {},
      radius: 0,
      startAngle: 0,
      endAngle: 0
    };
    
    let i = startIndex;
    
    while (i < lines.length - 1) {
      const code = lines[i];
      const value = lines[i + 1];
      
      if (code === '0') break;
      
      switch (code) {
        case '10': entity.center.x = parseFloat(value); break;
        case '20': entity.center.y = parseFloat(value); break;
        case '40': entity.radius = parseFloat(value); break;
        case '50': entity.startAngle = parseFloat(value); break;
        case '51': entity.endAngle = parseFloat(value); break;
      }
      
      i += 2;
    }
    
    entity.endIndex = i;
    return entity;
  }
  
  parseCircle(lines, startIndex) {
    const entity = {
      type: 'CIRCLE',
      center: {},
      radius: 0
    };
    
    let i = startIndex;
    
    while (i < lines.length - 1) {
      const code = lines[i];
      const value = lines[i + 1];
      
      if (code === '0') break;
      
      switch (code) {
        case '10': entity.center.x = parseFloat(value); break;
        case '20': entity.center.y = parseFloat(value); break;
        case '40': entity.radius = parseFloat(value); break;
      }
      
      i += 2;
    }
    
    entity.endIndex = i;
    return entity;
  }
  
  parseSpline(lines, startIndex) {
    const entity = {
      type: 'SPLINE',
      controlPoints: [],
      fitPoints: [],
      closed: false,
      degree: 3
    };
    
    let i = startIndex;
    let currentPoint = null;
    let parsingControlPoints = false;
    let parsingFitPoints = false;
    
    while (i < lines.length - 1) {
      const code = lines[i];
      const value = lines[i + 1];
      
      if (code === '0') break;
      
      switch (code) {
        case '70':
          entity.closed = (parseInt(value) & 1) === 1;
          break;
        case '71':
          entity.degree = parseInt(value);
          break;
        case '10':
          currentPoint = { x: parseFloat(value), y: 0 };
          parsingControlPoints = true;
          parsingFitPoints = false;
          break;
        case '20':
          if (currentPoint && parsingControlPoints) {
            currentPoint.y = parseFloat(value);
            entity.controlPoints.push(currentPoint);
            currentPoint = null;
          }
          break;
        case '11':
          currentPoint = { x: parseFloat(value), y: 0 };
          parsingFitPoints = true;
          parsingControlPoints = false;
          break;
        case '21':
          if (currentPoint && parsingFitPoints) {
            currentPoint.y = parseFloat(value);
            entity.fitPoints.push(currentPoint);
            currentPoint = null;
          }
          break;
      }
      
      i += 2;
    }
    
    entity.endIndex = i;
    return entity;
  }
  
  parseEllipse(lines, startIndex) {
    const entity = {
      type: 'ELLIPSE',
      center: {},
      majorAxis: {},
      axisRatio: 1,
      startAngle: 0,
      endAngle: 2 * Math.PI
    };
    
    let i = startIndex;
    
    while (i < lines.length - 1) {
      const code = lines[i];
      const value = lines[i + 1];
      
      if (code === '0') break;
      
      switch (code) {
        case '10': entity.center.x = parseFloat(value); break;
        case '20': entity.center.y = parseFloat(value); break;
        case '11': entity.majorAxis.x = parseFloat(value); break;
        case '21': entity.majorAxis.y = parseFloat(value); break;
        case '40': entity.axisRatio = parseFloat(value); break;
        case '41': entity.startAngle = parseFloat(value); break;
        case '42': entity.endAngle = parseFloat(value); break;
      }
      
      i += 2;
    }
    
    entity.endIndex = i;
    return entity;
  }
  
  getUnits() {
    return this.units;
  }
}


// Export for use
if (typeof module !== 'undefined' && module.exports) {
  module.exports = { DXFToSVGConverter };
}
