"use client"

import { useState, useEffect } from "react"
import { supabase } from "@/lib/supabase"
import { useAuth } from "@/hooks/useAuth"
import Navbar from "@/components/layout/navbar"
import Link from "next/link"
import CommentSection from "@/components/comments/comment-section"

interface Story {
  id: string
  title: string
  description: string | null
  genre: string
  tags: string[]
  status: "draft" | "published" | "completed"
  author_id: string
  created_at: string
  updated_at: string
  view_count: number
  like_count: number
  profiles: {
    username: string
    full_name: string | null
    bio: string | null
  }
}

interface Chapter {
  id: string
  title: string
  chapter_number: number
  word_count: number
  created_at: string
}

export default function StoryPage({ params }: { params: { id: string } }) {
  const [story, setStory] = useState<Story | null>(null)
  const [chapters, setChapters] = useState<Chapter[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState("")
  const [isLiked, setIsLiked] = useState(false)
  const [isFollowing, setIsFollowing] = useState(false)
  const { user } = useAuth()

  useEffect(() => {
    fetchStoryDetails()
    if (user) {
      checkUserInteractions()
    }
  }, [params.id, user])

  const fetchStoryDetails = async () => {
    try {
      // Fetch story with author profile
      const { data: storyData, error: storyError } = await supabase
        .from("stories")
        .select(
          `
          *,
          profiles:author_id (
            username,
            full_name,
            bio
          )
        `,
        )
        .eq("id", params.id)
        .in("status", ["published", "completed"])
        .single()

      if (storyError) throw storyError
      setStory(storyData)

      // Fetch chapters
      const { data: chaptersData, error: chaptersError } = await supabase
        .from("chapters")
        .select("id, title, chapter_number, word_count, created_at")
        .eq("story_id", params.id)
        .order("chapter_number")

      if (chaptersError) throw chaptersError
      setChapters(chaptersData || [])

      // Increment view count
      await supabase
        .from("stories")
        .update({ view_count: storyData.view_count + 1 })
        .eq("id", params.id)
    } catch (error: any) {
      setError(error.message)
    } finally {
      setLoading(false)
    }
  }

  const checkUserInteractions = async () => {
    if (!user || !story) return

    try {
      // Check if user liked the story
      const { data: likeData } = await supabase
        .from("likes")
        .select("id")
        .eq("user_id", user.id)
        .eq("story_id", params.id)
        .single()

      setIsLiked(!!likeData)

      // Check if user follows the author
      const { data: followData } = await supabase
        .from("follows")
        .select("id")
        .eq("follower_id", user.id)
        .eq("following_id", story.author_id)
        .single()

      setIsFollowing(!!followData)
    } catch (error) {
      // Ignore errors for checking interactions
    }
  }

  const toggleLike = async () => {
    if (!user || !story) return

    try {
      if (isLiked) {
        await supabase.from("likes").delete().eq("user_id", user.id).eq("story_id", story.id)
        setIsLiked(false)
        setStory({ ...story, like_count: story.like_count - 1 })
      } else {
        await supabase.from("likes").insert({ user_id: user.id, story_id: story.id })
        setIsLiked(true)
        setStory({ ...story, like_count: story.like_count + 1 })
      }
    } catch (error) {
      console.error("Error toggling like:", error)
    }
  }

  const toggleFollow = async () => {
    if (!user || !story) return

    try {
      if (isFollowing) {
        await supabase.from("follows").delete().eq("follower_id", user.id).eq("following_id", story.author_id)
        setIsFollowing(false)
      } else {
        await supabase.from("follows").insert({ follower_id: user.id, following_id: story.author_id })
        setIsFollowing(true)
      }
    } catch (error) {
      console.error("Error toggling follow:", error)
    }
  }

  if (loading) {
    return (
      <div className="min-h-screen bg-slate-50">
        <Navbar />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <div className="animate-pulse">
            <div className="h-8 bg-gray-200 rounded w-2/3 mb-4"></div>
            <div className="h-4 bg-gray-200 rounded w-1/3 mb-8"></div>
            <div className="space-y-4">
              <div className="h-32 bg-gray-200 rounded"></div>
              <div className="h-32 bg-gray-200 rounded"></div>
            </div>
          </div>
        </div>
      </div>
    )
  }

  if (error || !story) {
    return (
      <div className="min-h-screen bg-slate-50">
        <Navbar />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
          <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            {error || "Story not found"}
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="min-h-screen bg-slate-50">
      <Navbar />

      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div className="bg-white rounded-lg shadow-sm border overflow-hidden mb-8">
          {/* Story Header */}
          <div className="p-8 border-b">
            <div className="flex justify-between items-start mb-6">
              <div className="flex-1">
                <h1 className="text-3xl font-bold text-gray-900 mb-2">{story.title}</h1>
                <div className="flex items-center gap-4 text-sm text-gray-600 mb-4">
                  <Link href={`/profile/${story.profiles?.username}`} className="hover:text-blue-600 transition-colors">
                    by {story.profiles?.full_name || story.profiles?.username}
                  </Link>
                  <span>•</span>
                  <span>{story.genre}</span>
                  <span>•</span>
                  <span className="capitalize">{story.status}</span>
                </div>
                {story.description && <p className="text-gray-700 mb-4">{story.description}</p>}
                {story.tags.length > 0 && (
                  <div className="flex flex-wrap gap-2">
                    {story.tags.map((tag) => (
                      <span key={tag} className="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm">
                        {tag}
                      </span>
                    ))}
                  </div>
                )}
              </div>
            </div>

            <div className="flex items-center justify-between">
              <div className="flex items-center gap-6 text-sm text-gray-600">
                <span className="flex items-center gap-1">
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      strokeWidth={2}
                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                    />
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      strokeWidth={2}
                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                    />
                  </svg>
                  {story.view_count} views
                </span>
                <span className="flex items-center gap-1">
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      strokeWidth={2}
                      d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"
                    />
                  </svg>
                  {story.like_count} likes
                </span>
                <span>{chapters.length} chapters</span>
                <span>{chapters.reduce((sum, ch) => sum + ch.word_count, 0).toLocaleString()} words</span>
              </div>

              {user && user.id !== story.author_id && (
                <div className="flex gap-2">
                  <button
                    onClick={toggleLike}
                    className={`flex items-center gap-2 px-4 py-2 rounded-lg transition-colors ${
                      isLiked
                        ? "bg-red-100 text-red-700 hover:bg-red-200"
                        : "bg-gray-100 text-gray-700 hover:bg-gray-200"
                    }`}
                  >
                    <svg
                      className="w-4 h-4"
                      fill={isLiked ? "currentColor" : "none"}
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={2}
                        d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"
                      />
                    </svg>
                    {isLiked ? "Liked" : "Like"}
                  </button>
                  <button
                    onClick={toggleFollow}
                    className={`px-4 py-2 rounded-lg transition-colors ${
                      isFollowing
                        ? "bg-blue-100 text-blue-700 hover:bg-blue-200"
                        : "bg-blue-600 text-white hover:bg-blue-700"
                    }`}
                  >
                    {isFollowing ? "Following" : "Follow Author"}
                  </button>
                </div>
              )}
            </div>
          </div>

          {/* Chapters List */}
          <div className="p-8">
            <h2 className="text-xl font-semibold text-gray-900 mb-6">Chapters</h2>
            {chapters.length === 0 ? (
              <p className="text-gray-600">No chapters available yet.</p>
            ) : (
              <div className="space-y-3">
                {chapters.map((chapter) => (
                  <Link
                    key={chapter.id}
                    href={`/story/${story.id}/chapter/${chapter.chapter_number}`}
                    className="block p-4 border border-gray-200 rounded-lg hover:bg-gray-50 transition-colors"
                  >
                    <div className="flex justify-between items-center">
                      <div>
                        <h3 className="font-medium text-gray-900">
                          Chapter {chapter.chapter_number}: {chapter.title}
                        </h3>
                        <p className="text-sm text-gray-600 mt-1">
                          {chapter.word_count} words • {new Date(chapter.created_at).toLocaleDateString()}
                        </p>
                      </div>
                      <svg className="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                      </svg>
                    </div>
                  </Link>
                ))}
              </div>
            )}
          </div>

          {/* Comment Section */}
          <CommentSection storyId={story.id} title="Story Comments" />
        </div>
      </div>
    </div>
  )
}
