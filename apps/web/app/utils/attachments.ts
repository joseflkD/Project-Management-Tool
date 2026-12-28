/**
 * Files on tasks, comments and customers: what can be attached, shrinking big photos before they
 * go up, and the upload itself. The API checks all of this again
 * (TaskAttachment and TaskAttachmentController).
 */

/** Largest file the API takes: Vercel caps a request at about 4.5 MB. */
export const ATTACHMENT_MAX_BYTES = 4 * 1024 * 1024
export const MAX_FILES = 20 // on a task or a customer
export const ATTACHMENTS_PER_COMMENT = 5
export const INLINE_IMAGES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif']
export const ATTACHMENT_EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv']
export const ATTACHMENT_ACCEPT = ATTACHMENT_EXTENSIONS.map(e => `.${e}`).join(',')
export const ATTACHMENT_TYPES_TEXT = 'Images, PDFs, Office files, text or CSV'

export function fileExtension(name: string) {
  const dot = name.lastIndexOf('.')
  return dot > 0 ? name.slice(dot + 1).toLowerCase() : ''
}

/** Why a file can't be attached, or null when it can. Run after prepareFile. */
export function attachmentProblem(file: File) {
  if (!ATTACHMENT_EXTENSIONS.includes(fileExtension(file.name))) return "That type of file isn't supported. Use images, PDFs, Office documents, text or CSV files."
  if (file.size > ATTACHMENT_MAX_BYTES) return 'Files can be up to 4 MB.'
  if (file.size === 0) return 'This file is empty.'
  return null
}

export function formatBytes(bytes: number) {
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`
}

const ICONS: Record<string, string> = {
  pdf: 'picture_as_pdf',
  doc: 'description', docx: 'description', txt: 'article',
  xls: 'table_chart', xlsx: 'table_chart', csv: 'table_chart',
  ppt: 'slideshow', pptx: 'slideshow',
}
export function fileIcon(name: string) {
  return ICONS[fileExtension(name)] ?? 'draft'
}

const SHRINKABLE = ['image/jpeg', 'image/png', 'image/webp']
const MAX_SIDE = 2560
const EXT_FOR = { 'image/jpeg': 'jpg', 'image/webp': 'webp', 'image/png': 'png' } as Record<string, string>

/**
 * A photo over the size limit, made smaller: at most 2560px on its longest
 * side, as JPEG (WebP for PNGs, which keeps transparency). Anything else,
 * or a photo that can't be shrunk enough, comes back as it was.
 */
export async function prepareFile(file: File): Promise<File> {
  if (!SHRINKABLE.includes(file.type) || file.size <= ATTACHMENT_MAX_BYTES) return file
  let bitmap: ImageBitmap | null = null
  try {
    bitmap = await createImageBitmap(file) // turned upright from the photo's EXIF
    const type = file.type === 'image/jpeg' ? 'image/jpeg' : 'image/webp'
    let scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height))
    for (let i = 0; i < 4; i++, scale *= 0.75) {
      const canvas = document.createElement('canvas')
      canvas.width = Math.round(bitmap.width * scale)
      canvas.height = Math.round(bitmap.height * scale)
      canvas.getContext('2d')!.drawImage(bitmap, 0, 0, canvas.width, canvas.height)
      const blob = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, type, 0.85))
      // Browsers that can't write WebP give back a PNG instead
      if (blob && blob.size <= ATTACHMENT_MAX_BYTES && EXT_FOR[blob.type]) {
        const base = file.name.replace(/\.[^.]+$/, '')
        return new File([blob], `${base}.${EXT_FOR[blob.type]}`, { type: blob.type, lastModified: file.lastModified })
      }
    }
  } catch {
    // Not a readable image: let the size check say so
  } finally {
    bitmap?.close()
  }
  return file
}

export class UploadError extends Error {
  constructor(message: string, public retryable = false) {
    super(message)
  }
}

export interface UploadHandle {
  done: Promise<any>
  abort: () => void
}

/**
 * Send one file to an API path. XMLHttpRequest rather than fetch, because only
 * it reports upload progress. Rejects with a message to show.
 * With `forComment` the file waits for a comment to be posted with it.
 */
export function uploadFile(path: string, file: File, onProgress: (fraction: number) => void, forComment = false): UploadHandle {
  const config = useRuntimeConfig()
  const token = useCookie('sanctum_token').value
  const xhr = new XMLHttpRequest()

  const done = new Promise((resolve, reject) => {
    xhr.open('POST', `${config.public.apiBase}${path}`)
    xhr.setRequestHeader('Accept', 'application/json')
    if (token) xhr.setRequestHeader('Authorization', `Bearer ${token}`)
    xhr.upload.onprogress = (e) => { if (e.lengthComputable) onProgress(e.loaded / e.total) }
    xhr.onload = () => {
      let body: any = null
      try { body = JSON.parse(xhr.responseText) } catch {}
      if (xhr.status >= 200 && xhr.status < 300) return resolve(body)
      // Refused for good: trying again won't help
      if (xhr.status === 422) return reject(new UploadError(body?.errors?.file?.[0] ?? body?.message ?? "This file couldn't be added."))
      if (xhr.status === 413) return reject(new UploadError('Files can be up to 4 MB.'))
      if (xhr.status === 403) return reject(new UploadError("You can't add files here."))
      if (xhr.status === 404) return reject(new UploadError("What you're adding it to no longer exists."))
      if (xhr.status === 429) return reject(new UploadError('Too many uploads at once. Wait a minute and retry.', true))
      reject(new UploadError("Couldn't upload. Please retry.", true))
    }
    xhr.onerror = () => reject(new UploadError("Couldn't upload. Check your connection and retry.", true))
    xhr.onabort = () => reject(new UploadError('Upload cancelled.', true))
    const form = new FormData()
    form.append('file', file)
    if (forComment) form.append('for_comment', '1')
    xhr.send(form)
  })

  return { done, abort: () => xhr.abort() }
}
