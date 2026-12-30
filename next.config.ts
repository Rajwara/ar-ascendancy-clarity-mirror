import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Version 2 was removed after version 1 was approved; old links open the approved design.
  async redirects() {
    return [{ source: "/clarity-mirror/v2", destination: "/clarity-mirror", permanent: false }];
  },
  async headers() {
    return [
      {
        source: "/:path*",
        headers: [
          { key: "X-Robots-Tag", value: "noindex, nofollow, noarchive" },
          { key: "Referrer-Policy", value: "no-referrer" },
        ],
      },
    ];
  },
};

export default nextConfig;
