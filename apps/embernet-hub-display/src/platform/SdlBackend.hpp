#pragma once

#include <cstdint>

struct _lv_display_t;
struct _lv_indev_t;

namespace embernet::platform {

class SdlBackend final {
public:
    SdlBackend(std::int32_t width, std::int32_t height);

    [[nodiscard]] bool isRunning() const;

private:
    _lv_display_t* display_;
    _lv_indev_t* mouse_;
};

} // namespace embernet::platform

