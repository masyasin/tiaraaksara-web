// Photos live in src/assets/photos/<key>.(webp|jpg|png). Missing keys render a labelled placeholder.
const files = import.meta.glob("../assets/photos/*.{webp,jpg,jpeg,png,svg}", {
  eager: true,
  query: "?url",
  import: "default",
}) as Record<string, string>;

export const media: Record<string, string> = Object.fromEntries(
  Object.entries(files).map(([path, url]) => [path.split("/").pop()!.replace(/\.\w+$/, ""), url]),
);

export const hasMedia = (key: string) => key in media;
