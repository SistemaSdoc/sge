import * as React from "react"
import { Slot } from "radix-ui"

import { cn } from "@/lib/utils"
import { ChevronRightIcon, MoreHorizontalIcon } from "lucide-react"
import type { BreadcrumbItem as BreadcrumbItemData } from "@/types/navigation"

type BreadcrumbCapture = (id: string, items: BreadcrumbItemData[]) => void

const BreadcrumbCaptureContext = React.createContext<BreadcrumbCapture | null>(
  null
)

function BreadcrumbCaptureProvider({
  children,
  onCapture,
}: {
  children: React.ReactNode
  onCapture: BreadcrumbCapture
}) {
  return (
    <BreadcrumbCaptureContext.Provider value={onCapture}>
      {children}
    </BreadcrumbCaptureContext.Provider>
  )
}

function extractBreadcrumbText(children: React.ReactNode): string {
  return React.Children.toArray(children)
    .map((child) => {
      if (typeof child === "string" || typeof child === "number") {
        return String(child)
      }

      if (React.isValidElement<{ children?: React.ReactNode }>(child)) {
        return extractBreadcrumbText(child.props.children)
      }

      return ""
    })
    .join("")
    .replace(/\s+/g, " ")
    .trim()
}

function extractBreadcrumbHref(
  children: React.ReactNode
): BreadcrumbItemData["href"] {
  for (const child of React.Children.toArray(children)) {
    if (
      !React.isValidElement<{
        children?: React.ReactNode
        href?: BreadcrumbItemData["href"]
      }>(child)
    ) {
      continue
    }

    if (child.props.href !== undefined) {
      return child.props.href
    }

    const nestedHref = extractBreadcrumbHref(child.props.children)

    if (nestedHref !== undefined) {
      return nestedHref
    }
  }

  return undefined
}

function extractBreadcrumbItems(
  children: React.ReactNode
): BreadcrumbItemData[] {
  return React.Children.toArray(children).flatMap((child) => {
    if (!React.isValidElement<{ children?: React.ReactNode }>(child)) {
      return []
    }

    if (child.type === React.Fragment) {
      return extractBreadcrumbItems(child.props.children)
    }

    if (child.type !== BreadcrumbItem) {
      return []
    }

    const title = extractBreadcrumbText(child.props.children)

    if (!title) {
      return []
    }

    const href = extractBreadcrumbHref(child.props.children)

    return [{ title, ...(href === undefined ? {} : { href }) }]
  })
}

function Breadcrumb({ className, ...props }: React.ComponentProps<"nav">) {
  return (
    <nav
      aria-label="breadcrumb"
      data-slot="breadcrumb"
      className={cn(className)}
      {...props}
    />
  )
}

function BreadcrumbList({
  children,
  className,
  ...props
}: React.ComponentProps<"ol">) {
  const capture = React.useContext(BreadcrumbCaptureContext)
  const captureId = React.useId()
  const items: BreadcrumbItemData[] = capture
    ? extractBreadcrumbItems(children)
    : []
  const itemsRef = React.useRef(items)
  itemsRef.current = items
  const signature = JSON.stringify(items)

  React.useEffect(() => {
    if (!capture) {
      return
    }

    capture(captureId, itemsRef.current)

    return () => capture(captureId, [])
  }, [capture, captureId, signature])

  return (
    <ol
      data-slot="breadcrumb-list"
      className={cn(
        "flex flex-wrap items-center gap-1.5 text-xs wrap-break-word text-muted-foreground",
        className
      )}
      {...props}
    >
      {children}
    </ol>
  )
}

function BreadcrumbItem({ className, ...props }: React.ComponentProps<"li">) {
  return (
    <li
      data-slot="breadcrumb-item"
      className={cn("inline-flex items-center gap-1", className)}
      {...props}
    />
  )
}

function BreadcrumbLink({
  asChild,
  className,
  ...props
}: React.ComponentProps<"a"> & {
  asChild?: boolean
}) {
  const Comp = asChild ? Slot.Root : "a"

  return (
    <Comp
      data-slot="breadcrumb-link"
      className={cn("transition-colors hover:text-foreground", className)}
      {...props}
    />
  )
}

function BreadcrumbPage({ className, ...props }: React.ComponentProps<"span">) {
  return (
    <span
      data-slot="breadcrumb-page"
      role="link"
      aria-disabled="true"
      aria-current="page"
      className={cn("font-normal text-foreground", className)}
      {...props}
    />
  )
}

function BreadcrumbSeparator({
  children,
  className,
  ...props
}: React.ComponentProps<"li">) {
  return (
    <li
      data-slot="breadcrumb-separator"
      role="presentation"
      aria-hidden="true"
      className={cn("[&>svg]:size-3.5", className)}
      {...props}
    >
      {children ?? (
        <ChevronRightIcon />
      )}
    </li>
  )
}

function BreadcrumbEllipsis({
  className,
  ...props
}: React.ComponentProps<"span">) {
  return (
    <span
      data-slot="breadcrumb-ellipsis"
      role="presentation"
      aria-hidden="true"
      className={cn(
        "flex size-5 items-center justify-center [&>svg]:size-4",
        className
      )}
      {...props}
    >
      <MoreHorizontalIcon
      />
      <span className="sr-only">More</span>
    </span>
  )
}

export {
  BreadcrumbCaptureProvider,
  Breadcrumb,
  BreadcrumbList,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbPage,
  BreadcrumbSeparator,
  BreadcrumbEllipsis,
}
