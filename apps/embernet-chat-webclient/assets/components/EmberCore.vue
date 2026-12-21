<script setup>
import { ref, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  state: {
    type: String,
    default: 'idle'
  }
})

const canvasRef = ref(null)
let animationId = null
let t = 0
let energy = 0.6

function draw() {
  const canvas = canvasRef.value
  if (!canvas) return
  const ctx = canvas.getContext('2d')
  const w = canvas.width
  const h = canvas.height
  ctx.clearRect(0, 0, w, h)
  const cx = w / 2
  const cy = h / 2

  let targetEnergy = 0.6
  let speed = 0.01
  if (props.state === 'thinking')   { targetEnergy = 0.85; speed = 0.025 }
  if (props.state === 'responding') { targetEnergy = 1.1;  speed = 0.04 }
  energy += (targetEnergy - energy) * 0.05
  t += speed

  const breath = 1 + Math.sin(t * 1.5) * 0.03
  ctx.setTransform(breath, 0, 0, breath, cx * (1 - breath), cy * (1 - breath))

  const r = 15
  const sg = ctx.createRadialGradient(cx - 4, cy - 4, 2, cx, cy, r)
  sg.addColorStop(0, 'rgba(255,200,120,0.9)')
  sg.addColorStop(0.3, 'rgba(255,120,0,0.7)')
  sg.addColorStop(0.6, 'rgba(40,100,220,0.6)')
  sg.addColorStop(1, 'rgba(10,10,20,0.95)')
  ctx.fillStyle = sg
  ctx.beginPath()
  ctx.arc(cx, cy, r, 0, Math.PI * 2)
  ctx.fill()

  const glow = ctx.createRadialGradient(cx, cy, 8, cx, cy, r + 10)
  glow.addColorStop(0, `rgba(255,140,0,${0.35 * energy})`)
  glow.addColorStop(1, 'rgba(0,0,0,0)')
  ctx.fillStyle = glow
  ctx.beginPath()
  ctx.arc(cx, cy, r + 10, 0, Math.PI * 2)
  ctx.fill()

  for (let i = 0; i < 20; i++) {
    const angle = i * 0.2 + t
    const rad = 4 + Math.sin(t * 2 + i * 0.5) * 5
    const x = cx + Math.cos(angle) * rad
    const y = cy + Math.sin(angle) * rad
    ctx.beginPath()
    ctx.moveTo(cx, cy)
    ctx.lineTo(x, y)
    ctx.strokeStyle = i % 2 === 0
      ? `rgba(255,200,120,${0.12 * energy})`
      : `rgba(120,180,255,${0.12 * energy})`
    ctx.lineWidth = 0.5
    ctx.stroke()
  }

  const pulse = 3 + Math.sin(t * 3) * (1.2 * energy)
  const cg = ctx.createRadialGradient(cx, cy, 0, cx, cy, pulse)
  cg.addColorStop(0, 'rgba(255,255,200,1)')
  cg.addColorStop(1, 'rgba(255,140,0,0)')
  ctx.fillStyle = cg
  ctx.beginPath()
  ctx.arc(cx, cy, pulse, 0, Math.PI * 2)
  ctx.fill()

  ctx.setTransform(1, 0, 0, 1, 0, 0)
  animationId = requestAnimationFrame(draw)
}

onMounted(() => draw())
onUnmounted(() => { if (animationId) cancelAnimationFrame(animationId) })
</script>

<template>
  <canvas ref="canvasRef" width="36" height="36" class="ember-core" />
</template>

<style scoped>
.ember-core {
  display: block;
  flex-shrink: 0;
}
</style>
