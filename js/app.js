// Main application JavaScript
class WrimoApp {
  constructor() {
    this.init()
  }

  init() {
    console.log("Wrimo Stories Platform initialized")
    this.setupEventListeners()
  }

  setupEventListeners() {
    // Navigation event listeners
    document.addEventListener("DOMContentLoaded", () => {
      // Add smooth scrolling for anchor links
      document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener("click", function (e) {
          e.preventDefault()
          const target = document.querySelector(this.getAttribute("href"))
          if (target) {
            target.scrollIntoView({
              behavior: "smooth",
            })
          }
        })
      })
    })
  }

  // Utility function for API calls
  async apiCall(endpoint, method = "GET", data = null) {
    const options = {
      method: method,
      headers: {
        "Content-Type": "application/json",
      },
    }

    if (data) {
      options.body = JSON.stringify(data)
    }

    try {
      const response = await fetch(`api/${endpoint}`, options)
      return await response.json()
    } catch (error) {
      console.error("API call failed:", error)
      throw error
    }
  }

  async toggleLike(storyId) {
    return this.apiCall("interactions.php", "POST", {
      action: "like_story",
      story_id: storyId,
    })
  }

  async toggleFollow(userId) {
    return this.apiCall("interactions.php", "POST", {
      action: "follow_user",
      user_id: userId,
    })
  }

  async addComment(storyId, content, chapterId = null) {
    return this.apiCall("interactions.php", "POST", {
      action: "add_comment",
      story_id: storyId,
      chapter_id: chapterId,
      content: content,
    })
  }
}

// Initialize the application
const app = new WrimoApp()
