#include "platform/SdlBackend.hpp"

#include <lvgl.h>

#include <stdexcept>

namespace embernet::platform {

SdlBackend::SdlBackend(const std::int32_t width, const std::int32_t height)
    : display_{lv_sdl_window_create(width, height)}
    , mouse_{nullptr}
{
    if (display_ == nullptr) {
        throw std::runtime_error{"SDL display could not be created"};
    }

    mouse_ = lv_sdl_mouse_create();
    if (mouse_ == nullptr) {
        throw std::runtime_error{"SDL mouse input could not be created"};
    }

    lv_indev_set_display(mouse_, display_);
}

bool SdlBackend::isRunning() const
{
    return lv_display_get_next(nullptr) != nullptr;
}

} // namespace embernet::platform

